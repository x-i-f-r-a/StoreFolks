<?php

namespace App\Billing;

use App\Models\BillingPlanId;
use App\Models\Domain;
use App\Models\Order;
use App\Models\Product;
use App\Support\Media;
use Illuminate\Support\Facades\Cache;
use App\Models\Store;
use App\Models\StoreSubscription;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * A store's plan with the platform, paid through the platform's own Razorpay account (Subscriptions). The merchant pays on
 * Razorpay's page, Razorpay's webhooks tell us what happened, and the subscription row here is only a record of that.
 * Nothing here ever touches the store's own sales or payment keys.
 */
class Billing
{
    private const API = 'https://api.razorpay.com/v1';

    public static function configured(): bool
    {
        return filled(config('storefolks.billing.razorpay.key_id')) && filled(config('storefolks.billing.razorpay.key_secret'));
    }

    /** @return array<string, array<string, mixed>> */
    public static function plans(): array
    {
        $gst = (int) config('storefolks.billing.gst_percent');
        $months = (int) config('storefolks.billing.yearly_months');

        return collect(config('storefolks.billing.plans'))->map(fn (array $p) => $p + [
            'yearly' => $p['monthly'] * $months,
            // What is actually charged, with GST added.
            'chargeMonthly' => (int) round($p['monthly'] * (100 + $gst) / 100),
            'chargeYearly' => (int) round($p['monthly'] * $months * (100 + $gst) / 100),
        ])->all();
    }

    /** @return array<string, int|null> The limits the store has now: its plan's, the trial's while trialing, the smallest plan's once lapsed. */
    public function limits(Store $store): array
    {
        $s = $this->subscription($store);
        $plans = config('storefolks.billing.plans');
        $key = $s->plan && $s->status !== 'trialing' ? $s->plan : (string) config('storefolks.billing.trial_plan');

        if (! $this->inGoodStanding($s) && $s->status !== 'trialing') {
            $key = array_key_first($plans);
        }

        return $plans[$key]['limits'] ?? $plans[array_key_first($plans)]['limits'];
    }

    /** @return array<string, int> What the store is using against those limits. Storage is counted from the media disk and remembered for a while. */
    public function usage(Store $store): array
    {
        $storage = Cache::remember("billing:storage:{$store->id}", now()->addMinutes(30), function () use ($store) {
            $disk = Media::disk();

            return (int) round(collect($disk->allFiles("stores/{$store->id}"))->sum(fn ($f) => $disk->size($f)) / 1_048_576);
        });

        return [
            'products' => Product::query()->withoutGlobalScopes()->where('store_id', $store->id)->count(),
            'orders' => Order::query()->withoutGlobalScopes()->where('store_id', $store->id)->where('placed_at', '>=', now()->startOfMonth())->count(),
            'storage_mb' => $storage,
            'domains' => Domain::query()->where('store_id', $store->id)->count(),
        ];
    }

    /**
     * Why one more of this thing may not be added, or null when it may. Only ever answers when billing is enforced:
     * until then every limit is a number on the Billing screen, nothing more.
     */
    public function refusal(Store $store, string $what): ?string
    {
        if (! config('storefolks.billing.enforce') || ! in_array($what, ['products', 'domains'], true)) {
            return null;
        }

        $limit = $this->limits($store)[$what] ?? null;

        if ($limit === null || $this->usage($store)[$what] < $limit) {
            return null;
        }

        return "Your plan includes {$limit} ".($what === 'products' ? 'products' : 'domains').'. Choose a bigger plan in Settings, Billing to add more.';
    }

    /** The store's subscription record, started as a free trial the first time anyone asks. */
    public function subscription(Store $store): StoreSubscription
    {
        return StoreSubscription::query()->withoutGlobalScopes()->firstOrCreate(
            ['store_id' => $store->id],
            ['status' => 'trialing', 'trial_ends_at' => now()->addDays((int) config('storefolks.billing.trial_days'))],
        );
    }

    /** Is the store in good standing: in its trial, paid up, or inside the days it is still allowed after a plan ends. */
    public function inGoodStanding(StoreSubscription $s): bool
    {
        $grace = (int) config('storefolks.billing.grace_days');

        return match ($s->status) {
            'trialing' => $s->trial_ends_at?->isFuture() ?? false,
            'active' => true,
            // A cancelled plan runs to the end of the period that was paid for; a late payment gets the grace days.
            'cancelled', 'past_due' => $s->current_period_end?->copy()->addDays($s->status === 'past_due' ? $grace : 0)->isFuture() ?? false,
            default => false,
        };
    }

    /** True only when enforcement is on and the store is beyond its trial and grace days. Off by default, so nobody is ever locked out by accident. */
    public function blocked(Store $store): bool
    {
        if (! config('storefolks.billing.enforce')) {
            return false;
        }

        $s = $this->subscription($store);
        $end = $s->current_period_end ?? $s->trial_ends_at;

        return ! $this->inGoodStanding($s) && ($end === null || $end->copy()->addDays((int) config('storefolks.billing.grace_days'))->isPast());
    }

    /** @return array<string, mixed> What the Billing screen and the banner show. */
    public function summary(Store $store): array
    {
        $s = $this->subscription($store);

        return [
            'status' => $s->status,
            'plan' => $s->plan,
            'period' => $s->period,
            'trialEndsAt' => $s->trial_ends_at?->toIso8601String(),
            'trialDaysLeft' => $s->status === 'trialing' ? max(0, (int) ceil(now()->diffInHours($s->trial_ends_at, false) / 24)) : null,
            'renewsAt' => $s->current_period_end?->toIso8601String(),
            'cancelAtPeriodEnd' => $s->cancel_at_period_end,
            'goodStanding' => $this->inGoodStanding($s),
        ];
    }

    /**
     * Start a subscription on Razorpay and return the address of its payment page.
     *
     * @throws BillingFailed
     */
    public function subscribe(Store $store, string $plan, string $period, ?User $by = null): string
    {
        $def = self::plans()[$plan] ?? throw new BillingFailed('Choose a plan.');

        if (! in_array($period, ['monthly', 'yearly'], true)) {
            throw new BillingFailed('Choose monthly or yearly.');
        }

        $s = $this->subscription($store);

        if ($s->status === 'active' && ! $s->cancel_at_period_end) {
            throw new BillingFailed('This store already has a plan. Cancel it first to switch.');
        }

        $planId = $this->razorpayPlan($plan, $period, $def);

        $created = $this->call('post', '/subscriptions', array_filter([
            'plan_id' => $planId,
            'total_count' => $period === 'monthly' ? 120 : 10,
            'customer_notify' => 1,
            'notes' => ['store_id' => (string) $store->id, 'plan' => $plan, 'period' => $period],
            'notify_info' => $by?->email ? ['notify_email' => $by->email] : null,
        ]), 'start the subscription');

        if (empty($created['id']) || empty($created['short_url'])) {
            throw new BillingFailed('Razorpay did not give a payment page. Please try again.');
        }

        $s->update(['plan' => $plan, 'period' => $period, 'status' => 'pending', 'razorpay_subscription_id' => $created['id'], 'cancel_at_period_end' => false]);

        return (string) $created['short_url'];
    }

    /** Stop renewing at the end of the period already paid for. @throws BillingFailed */
    public function cancel(Store $store): void
    {
        $s = $this->subscription($store);

        if (! $s->razorpay_subscription_id || ! in_array($s->status, ['active', 'past_due', 'pending'], true)) {
            throw new BillingFailed('There is no plan to cancel.');
        }

        $this->call('post', "/subscriptions/{$s->razorpay_subscription_id}/cancel", ['cancel_at_cycle_end' => $s->status === 'active' ? 1 : 0], 'cancel the subscription');
        $s->update($s->status === 'active' ? ['cancel_at_period_end' => true] : ['status' => 'cancelled']);
    }

    /** Ask Razorpay where the subscription stands, for when a webhook was missed. @throws BillingFailed */
    public function refresh(Store $store): StoreSubscription
    {
        $s = $this->subscription($store);

        if ($s->razorpay_subscription_id) {
            $this->apply($s, (array) $this->call('get', "/subscriptions/{$s->razorpay_subscription_id}", [], 'check the subscription'), 'refresh');
        }

        return $s->fresh();
    }

    /** Verify and apply a Razorpay webhook. Returns false for a forged or unknown call. */
    public function webhook(string $body, ?string $signature): bool
    {
        $secret = (string) config('storefolks.billing.razorpay.webhook_secret');

        if ($secret === '' || ! hash_equals(hash_hmac('sha256', $body, $secret), (string) $signature)) {
            return false;
        }

        $event = json_decode($body, true);
        $entity = $event['payload']['subscription']['entity'] ?? null;

        if (! is_array($entity) || ! str_starts_with((string) ($event['event'] ?? ''), 'subscription.')) {
            return true; // a signed event we do not act on: accepted so Razorpay stops retrying
        }

        $s = StoreSubscription::query()->withoutGlobalScopes()->where('razorpay_subscription_id', $entity['id'] ?? '')->first();

        // Our own notes name the store, in case the subscription id was never saved (a crash after Razorpay accepted it).
        if (! $s && ($storeId = (int) ($entity['notes']['store_id'] ?? 0)) && ($store = Store::query()->find($storeId))) {
            $s = $this->subscription($store);
            $s->update(['razorpay_subscription_id' => $entity['id'], 'plan' => $entity['notes']['plan'] ?? null, 'period' => $entity['notes']['period'] ?? null]);
        }

        if ($s) {
            $this->apply($s, $entity, (string) $event['event']);
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $entity  A Razorpay subscription.
     */
    private function apply(StoreSubscription $s, array $entity, string $event): void
    {
        $status = match ($entity['status'] ?? '') {
            'active', 'authenticated' => 'active',
            'pending', 'halted' => 'past_due',
            'cancelled' => 'cancelled',
            'completed', 'expired' => 'expired',
            default => $s->status,
        };

        // "authenticated" is the customer agreeing to pay; money has not moved yet, so it is not an active plan until charged or activated.
        if (($entity['status'] ?? '') === 'authenticated' && ! in_array($event, ['subscription.charged', 'subscription.activated'], true)) {
            $status = $s->status === 'active' ? 'active' : 'pending';
        }

        $s->update(array_filter([
            'status' => $status,
            'current_period_end' => isset($entity['current_end']) ? Carbon::createFromTimestamp((int) $entity['current_end']) : null,
            'cancel_at_period_end' => in_array($status, ['cancelled', 'expired'], true) ? false : null,
            'last_event' => $event,
            'last_event_at' => now(),
        ], fn ($v) => $v !== null));
    }

    /** A Razorpay plan for this price, created once. @param array<string, mixed> $def */
    private function razorpayPlan(string $plan, string $period, array $def): string
    {
        $amount = $period === 'monthly' ? $def['chargeMonthly'] : $def['chargeYearly'];
        $key = "$plan.$period.$amount";

        if ($known = BillingPlanId::query()->where('key', $key)->value('razorpay_plan_id')) {
            return $known;
        }

        $made = $this->call('post', '/plans', [
            'period' => $period === 'monthly' ? 'monthly' : 'yearly',
            'interval' => 1,
            'item' => ['name' => "{$def['name']} ({$period})", 'amount' => $amount, 'currency' => 'INR', 'description' => 'Includes GST'],
        ], 'set up the plan');

        BillingPlanId::query()->create(['key' => $key, 'razorpay_plan_id' => $made['id']]);

        return (string) $made['id'];
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function call(string $method, string $path, array $body, string $doing): array
    {
        if (! self::configured()) {
            throw new BillingFailed('Billing is not switched on for this platform yet.');
        }

        $response = $this->http()->{$method}(self::API.$path, $body);

        if (! $response->successful()) {
            $this->fail($response, $doing);
        }

        return (array) $response->json();
    }

    private function http(): PendingRequest
    {
        return Http::withBasicAuth((string) config('storefolks.billing.razorpay.key_id'), (string) config('storefolks.billing.razorpay.key_secret'))->acceptJson()->asJson()->timeout(20);
    }

    private function fail(Response $response, string $doing): never
    {
        report(new \RuntimeException("Billing could not $doing: HTTP {$response->status()} ".mb_substr((string) $response->body(), 0, 400)));

        throw new BillingFailed("We could not $doing. Please try again in a moment.");
    }
}
