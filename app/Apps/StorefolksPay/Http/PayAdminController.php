<?php

namespace App\Apps\StorefolksPay\Http;

use App\Apps\StorefolksPay\Models\PayAccount;
use App\Apps\StorefolksPay\PartnerApi;
use App\Domains\StoreResolver;
use App\Payments\PaymentFailed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** The merchant's side of StoreFolks Pay: tell Cashfree about the business, finish KYC, see the status. */
class PayAdminController
{
    private const TYPES = ['Individual', 'Proprietorship', 'LLP', 'Partnership', 'Private Limited', 'Public Limited', 'Trust', 'Society', 'NGO', 'Hindu Undivided Family (HUF)'];

    public function __construct(private PartnerApi $api) {}

    public function show(Request $request): Response
    {
        $store = $request->attributes->get('store');
        $account = PayAccount::query()->first();

        return Inertia::render('apps/storefolks-pay/index', [
            'available' => PartnerApi::configured(),
            'live' => PartnerApi::live(),
            'stage' => $account?->stage(),
            'email' => $store->owner->email,
            'phone' => $store->phone ?? '',
            'types' => self::TYPES,
            'states' => config('storefolks.states'),
        ]);
    }

    /** Create the store's Cashfree sub-merchant. The details go to Cashfree and are not kept here. */
    public function create(Request $request, StoreResolver $resolver): RedirectResponse
    {
        abort_unless(PartnerApi::configured(), 404);

        $store = $request->attributes->get('store');

        if (PayAccount::query()->exists()) {
            throw ValidationException::withMessages(['legal_name' => 'Your payment account has already been created.']);
        }

        $d = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'legal_name' => ['required', 'string', 'min:2', 'max:120'],
            'business_type' => ['required', Rule::in(self::TYPES)],
            'pan' => ['required', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'],
            'gstin' => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'address' => ['required', 'string', 'max:200'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['required', Rule::in(config('storefolks.states'))],
            'pincode' => ['required', 'regex:/^[1-9]\d{5}$/'],
            'account_number' => ['required', 'regex:/^\d{6,20}$/'],
            'ifsc' => ['required', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'],
            'signatory' => ['required', 'string', 'min:2', 'max:100'],
            'signatory_pan' => ['required', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'],
            'agree' => ['accepted'],
        ], [
            'pan.regex' => 'Enter the PAN in capitals, like ABCDE1234F.',
            'signatory_pan.regex' => 'Enter the PAN in capitals, like ABCDE1234F.',
            'gstin.regex' => 'Enter a valid 15-character GSTIN, or leave it empty.',
            'ifsc.regex' => 'Enter a valid IFSC, like HDFC0001234.',
            'phone.regex' => 'Enter a valid 10-digit mobile number.',
            'agree.accepted' => 'Please confirm the details are correct and you agree to Cashfree\'s terms.',
        ]);

        $site = (request()->getScheme()).'://'.$resolver->canonicalHost($store);
        $merchantId = 'sf-'.$store->id.'-'.Str::lower(Str::random(6));

        try {
            $made = $this->api->createMerchant([
                'merchant_id' => $merchantId,
                'merchant_email' => $d['email'],
                'merchant_name' => Str::limit($store->name, 60, ''),
                'poc_phone' => $d['phone'],
                'merchant_site_url' => $site,
                'business_details' => array_filter([
                    'business_legal_name' => $d['legal_name'],
                    'business_type' => $d['business_type'],
                    'business_model' => 'B2C',
                    'business_pan' => $d['pan'],
                    'business_address' => $d['address'],
                    'business_city' => $d['city'],
                    'business_state' => $d['state'],
                    'business_postalcode' => $d['pincode'],
                    'business_country' => 'India',
                    'business_gstin' => $d['gstin'] ?? null,
                    'business_non_gst_declaration' => empty($d['gstin']) ? 'My annual turnover is less than GST prescribed limit' : null,
                ]),
                'website_details' => ['website_checkout_page' => $site.'/checkout', 'website_product_service' => $site, 'website_contact_us' => $site],
                'bank_account_details' => ['bank_account_number' => $d['account_number'], 'bank_ifsc' => $d['ifsc']],
                'signatory_details' => ['signatory_name' => $d['signatory'], 'signatory_pan' => $d['signatory_pan']],
            ]);
        } catch (PaymentFailed $e) {
            throw ValidationException::withMessages(['legal_name' => $e->getMessage()]);
        }

        $account = PayAccount::create(['merchant_id' => $merchantId]);
        $account->absorb($made);

        return back()->toast('Details sent. Next, verify your business.');
    }

    /** A fresh one-hour link for the KYC screen. Only the owner of an unfinished account can ask for one. */
    public function link(Request $request, StoreResolver $resolver): JsonResponse
    {
        $account = PayAccount::query()->firstOrFail();
        abort_if($account->canTakePayments(), 409);

        try {
            $url = $this->api->onboardingLink($account->merchant_id, request()->getScheme().'://'.$resolver->canonicalHost($request->attributes->get('store')) .'/');
        } catch (PaymentFailed $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['link' => $url]);
    }

    public function refresh(): RedirectResponse
    {
        $account = PayAccount::query()->firstOrFail();

        try {
            $account->absorb($this->api->status($account->merchant_id));
        } catch (PaymentFailed $e) {
            return back()->toast($e->getMessage(), 'error');
        }

        return back()->toast($account->canTakePayments() ? 'Your payment account is active.' : 'Status updated.');
    }
}
