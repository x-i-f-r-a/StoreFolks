import { Head, router, useForm } from '@inertiajs/react';
import { Check, CreditCard, Loader2, RefreshCw } from 'lucide-react';
import { useState } from 'react';

import { confirmDialog } from '@/components/admin/confirm';
import { Section } from '@/components/admin/page-header';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import { limitLines, usageRows } from '@/lib/plan-limits';
import type { Limits } from '@/lib/plan-limits';
import { cancel, refresh, subscribe } from '@/routes/settings/billing';

type Plan = { key: string; name: string; blurb: string; popular?: boolean; features: string[]; limits: Limits; monthly: number; yearly: number; chargeMonthly: number; chargeYearly: number };
type Subscription = {
    status: 'trialing' | 'pending' | 'active' | 'past_due' | 'cancelled' | 'expired';
    plan: string | null;
    period: 'monthly' | 'yearly' | null;
    trialEndsAt: string | null;
    trialDaysLeft: number | null;
    renewsAt: string | null;
    cancelAtPeriodEnd: boolean;
    goodStanding: boolean;
};

const rupees = (paise: number) => `₹${(paise / 100).toLocaleString('en-IN', { maximumFractionDigits: 0 })}`;

const badge: Record<Subscription['status'], [string, 'success' | 'warning' | 'danger' | 'info' | 'neutral']> = {
    trialing: ['Free trial', 'info'],
    pending: ['Waiting for payment', 'warning'],
    active: ['Active', 'success'],
    past_due: ['Payment failed', 'danger'],
    cancelled: ['Cancelled', 'neutral'],
    expired: ['Ended', 'neutral'],
};

export default function Billing({ subscription: s, plans, gst, trialDays, available, yearlyMonths, limits, usage }: { subscription: Subscription; plans: Plan[]; gst: number; trialDays: number; available: boolean; yearlyMonths: number; limits: Limits; usage: Limits }) {
    const [period, setPeriod] = useState<'monthly' | 'yearly'>(s.period ?? 'monthly');
    const form = useForm({ plan: '', period: 'monthly' });
    const current = plans.find((p) => p.key === s.plan);
    const paid = s.status === 'active' || s.status === 'past_due';
    const error = (form.errors as Record<string, string>).plan;

    const choose = (plan: string) => {
        form.transform(() => ({ plan, period }));
        form.post(subscribe.url(), { preserveScroll: true });
    };

    return (
        <>
            <Head title="Billing" />
            <div className="space-y-6">
                <Section split title="Your plan" description="What you pay the platform. We never take a cut of your sales.">
                    <div className="grid gap-3 text-sm">
                        <p className="flex flex-wrap items-center gap-2">
                            <span className="text-lg font-semibold">{current ? `${current.name} · ${s.period}` : 'No plan yet'}</span>
                            <StatusBadge value={`sub_${s.status}`} label={badge[s.status][0]} tone={badge[s.status][1]} />
                        </p>
                        {s.status === 'trialing' && (
                            <p className="text-muted-foreground">
                                {s.goodStanding ? `Your free trial ends ${formatDate(s.trialEndsAt!)}` : `Your free trial ended ${formatDate(s.trialEndsAt!)}`}. Everything is included while you try it: {trialDays} days, no card needed.
                            </p>
                        )}
                        {s.status === 'active' && s.renewsAt && <p className="text-muted-foreground">{s.cancelAtPeriodEnd ? `Ends on ${formatDate(s.renewsAt)}. It will not renew.` : `Renews on ${formatDate(s.renewsAt)}.`}</p>}
                        {s.status === 'past_due' && <p className="text-destructive">The last payment did not go through. Razorpay retries it; you can also pay again by choosing your plan below.</p>}
                        {s.status === 'pending' && <p className="text-muted-foreground">You started a plan but the payment is not confirmed yet. If you already paid, check the status.</p>}
                        {(s.status === 'cancelled' || s.status === 'expired') && s.renewsAt && <p className="text-muted-foreground">{s.goodStanding ? `Active until ${formatDate(s.renewsAt)}.` : `Ended on ${formatDate(s.renewsAt)}.`}</p>}
                        <div className="flex flex-wrap gap-2">
                            {(s.status === 'pending' || paid) && (
                                <Button variant="outline" size="sm" onClick={() => router.post(refresh.url(), {}, { preserveScroll: true })}>
                                    <RefreshCw /> Check status
                                </Button>
                            )}
                            {s.status === 'active' && !s.cancelAtPeriodEnd && (
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={async () => (await confirmDialog({ title: 'Cancel your plan?', description: 'It stays active until the end of the period you paid for, then stops. You can choose a plan again any time.', confirm: 'Cancel plan', destructive: true })) && router.post(cancel.url(), {}, { preserveScroll: true })}
                                >
                                    Cancel plan
                                </Button>
                            )}
                        </div>
                    </div>
                </Section>

                <Section split title="What you are using" description="Against the limits of your current plan. Orders over the number are still taken; we will only ask you to move up.">
                    <ul className="grid gap-4 sm:grid-cols-2">
                        {usageRows.map((r) => {
                            const used = usage[r.key] ?? 0;
                            const limit = limits[r.key];
                            const pct = limit ? Math.min(100, Math.round((used / limit) * 100)) : 0;

                            return (
                                <li key={r.key} className="text-sm">
                                    <div className="flex items-baseline justify-between gap-2">
                                        <span className="font-medium">{r.label}</span>
                                        <span className="text-muted-foreground tabular-nums">
                                            {r.format(used)} of {limit === null ? 'unlimited' : r.format(limit)}
                                        </span>
                                    </div>
                                    <div className="mt-1.5 h-1.5 overflow-hidden rounded-full bg-muted" role="progressbar" aria-label={r.label} aria-valuenow={pct} aria-valuemin={0} aria-valuemax={100}>
                                        <div className={`h-full rounded-full ${pct >= 100 ? 'bg-destructive' : pct >= 80 ? 'bg-warning' : 'bg-brand'}`} style={{ width: `${pct}%` }} />
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                </Section>

                <Section title="Plans" description={`Prices are in rupees and exclude GST (${gst}% is added at payment).`}>
                    {!available && <p className="mb-4 rounded-lg bg-muted p-3 text-sm text-muted-foreground">Paid plans are not switched on for this platform yet. Everything works during your trial.</p>}
                    <div role="radiogroup" aria-label="Billing period" className="mb-5 inline-flex rounded-full border p-1 text-sm">
                        {(['monthly', 'yearly'] as const).map((p) => (
                            <button key={p} type="button" role="radio" aria-checked={period === p} onClick={() => setPeriod(p)} className={`rounded-full px-4 py-1.5 font-medium transition-colors ${period === p ? 'bg-foreground text-background' : 'text-muted-foreground hover:text-foreground'}`}>
                                {p === 'monthly' ? 'Monthly' : `Yearly (${12 - yearlyMonths} months free)`}
                            </button>
                        ))}
                    </div>
                    {error && (
                        <p role="alert" className="mb-4 rounded-lg bg-destructive-soft p-3 text-sm text-destructive">
                            {error}
                        </p>
                    )}
                    <div className="grid gap-4 md:grid-cols-3">
                        {plans.map((p) => {
                            const isCurrent = paid && s.plan === p.key && s.period === period && !s.cancelAtPeriodEnd;

                            return (
                                <div key={p.key} className={`relative flex flex-col rounded-2xl border p-5 ${p.popular ? 'border-brand ring-2 ring-brand/20' : ''}`}>
                                    {p.popular && <span className="absolute -top-3 left-5 rounded-full bg-brand px-3 py-0.5 text-[11px] font-semibold text-brand-foreground">Most popular</span>}
                                    <h3 className="text-base font-semibold">{p.name}</h3>
                                    <p className="mt-1 min-h-10 text-sm text-muted-foreground">{p.blurb}</p>
                                    <p className="mt-3 flex items-baseline gap-1">
                                        <span className="text-3xl font-semibold tabular-nums">{rupees(period === 'monthly' ? p.monthly : p.yearly)}</span>
                                        <span className="text-sm text-muted-foreground">/{period === 'monthly' ? 'month' : 'year'}</span>
                                    </p>
                                    <ul className="mt-4 space-y-2 border-y py-3 text-sm font-medium">
                                        {limitLines(p.limits).map((l) => (
                                            <li key={l} className="flex gap-2">
                                                <Check className="mt-0.5 size-4 shrink-0 text-brand" aria-hidden="true" /> {l}
                                            </li>
                                        ))}
                                    </ul>
                                    <ul className="mt-3 flex-1 space-y-2 text-sm">
                                        {p.features.map((f) => (
                                            <li key={f} className="flex gap-2">
                                                <Check className="mt-0.5 size-4 shrink-0 text-brand" aria-hidden="true" /> {f}
                                            </li>
                                        ))}
                                    </ul>
                                    <Button className="mt-5" variant={p.popular ? 'default' : 'outline'} disabled={!available || form.processing || (paid && !s.cancelAtPeriodEnd)} onClick={() => choose(p.key)}>
                                        {form.processing && form.data.plan === p.key ? <Loader2 className="animate-spin" /> : <CreditCard />} {isCurrent ? 'Your plan' : paid && !s.cancelAtPeriodEnd ? 'Cancel your plan to switch' : 'Choose plan'}
                                    </Button>
                                </div>
                            );
                        })}
                    </div>
                    <p className="mt-4 text-xs text-muted-foreground">You pay on Razorpay's secure page by card, UPI or netbanking, and Razorpay renews it for you. To switch plans, cancel the current one and choose another when it ends.</p>
                </Section>
            </div>
        </>
    );
}
