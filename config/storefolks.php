<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Store domain
    |--------------------------------------------------------------------------
    |
    | Base domain under which every store gets a free subdomain
    | (e.g. my-shop.{store_domain}). Never hardcode this elsewhere.
    |
    */

    'store_domain' => env('STORE_DOMAIN', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),

    /*
    |--------------------------------------------------------------------------
    | Custom domains
    |--------------------------------------------------------------------------
    |
    | Merchants point their domain at server_ip (A record, bare domains) or
    | cname_target (CNAME, www/subdomains). Caddy issues the certificate on
    | first visit after asking /internal/caddy/ask, which needs caddy_ask_token.
    |
    */

    'domains' => [
        'server_ip' => env('STORE_SERVER_IP'),
        'cname_target' => env('STORE_CNAME_TARGET', 'stores.'.parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        'caddy_ask_token' => env('CADDY_ASK_TOKEN'),
        'max_per_store' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Platform team
    |--------------------------------------------------------------------------
    |
    | Super admin addresses that get internal alerts (new sign-ups). Comma
    | separated in SUPERADMIN_EMAIL. Leave empty to send nothing.
    |
    */

    'admin_emails' => array_values(array_filter(array_map('trim', explode(',', (string) env('SUPERADMIN_EMAIL', ''))))),

    /** Extra hostnames that serve the admin app instead of a store. */
    'extra_app_hosts' => array_filter(explode(',', (string) env('EXTRA_APP_HOSTS', ''))),

    /*
    |--------------------------------------------------------------------------
    | Reserved subdomains
    |--------------------------------------------------------------------------
    */

    'reserved_slugs' => [
        'www', 'app', 'admin', 'api', 'apps', 'auth', 'login', 'register', 'dashboard',
        'help', 'support', 'docs', 'blog', 'status', 'mail', 'cdn', 'assets', 'static',
        'checkout', 'cart', 'shop', 'store', 'stores', 'billing', 'settings', 'webhooks',
    ],

    /*
    |--------------------------------------------------------------------------
    | Media disk
    |--------------------------------------------------------------------------
    |
    | Disk used for merchant uploads. "public" locally; point it at an
    | S3-compatible disk (Cloudflare R2) in production via MEDIA_DISK.
    |
    */

    'media_disk' => env('MEDIA_DISK', 'public'),

    /*
    |--------------------------------------------------------------------------
    | StoreFolks Pay (Cashfree Embedded Payments partner program)
    |--------------------------------------------------------------------------
    |
    | The platform's partner API key from the Cashfree Partner Dashboard, Developers.
    | It authenticates us as a partner; every store is its own Cashfree sub-merchant and is
    | settled by Cashfree. Leave empty and the app is never offered.
    |
    */

    'pay' => [
        'partner_api_key' => env('STOREFOLKS_PAY_PARTNER_KEY'),
        'mode' => env('STOREFOLKS_PAY_MODE', 'test'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Billing (what a store pays the platform)
    |--------------------------------------------------------------------------
    |
    | Flat plans, no commission on sales. Prices are in paise and exclude GST, which is added when charging.
    | These prices are the ones shown on the home page and the Billing screen: change them here.
    | The Razorpay keys are the platform's own account (not a merchant's). With "enforce" off, nothing is ever
    | blocked: the Billing screen, reminders and records all work, and a store whose plan lapsed keeps selling.
    |
    */

    'billing' => [
        'trial_days' => 14,
        'grace_days' => 7,
        'enforce' => (bool) env('BILLING_ENFORCE', false),
        'gst_percent' => 18,
        'yearly_months' => 10, // a year is charged as this many months: two months free
        'razorpay' => [
            'key_id' => env('BILLING_RAZORPAY_KEY_ID'),
            'key_secret' => env('BILLING_RAZORPAY_KEY_SECRET'),
            'webhook_secret' => env('BILLING_RAZORPAY_WEBHOOK_SECRET'),
        ],
        // limits: null means no limit. Orders are counted per calendar month and never stop a shopper from buying;
        // products and domains are only enforced when "enforce" is on. Trials get the Growth limits.
        'trial_plan' => 'growth',
        'plans' => [
            'starter' => ['name' => 'Starter', 'monthly' => 49900, 'blurb' => 'For sellers getting their first online store live.', 'limits' => ['products' => 100, 'orders' => 100, 'storage_mb' => 1024, 'domains' => 1], 'features' => ['Online store and templates', 'Every app included', 'GST invoices', 'Email support']],
            'growth' => ['name' => 'Growth', 'monthly' => 99900, 'blurb' => 'For growing brands that run ads and need more room.', 'popular' => true, 'limits' => ['products' => 1000, 'orders' => 1000, 'storage_mb' => 10240, 'domains' => 3], 'features' => ['Everything in Starter', 'Priority support']],
            'pro' => ['name' => 'Pro', 'monthly' => 199900, 'blurb' => 'For established brands with higher volume.', 'limits' => ['products' => 10000, 'orders' => 10000, 'storage_mb' => 51200, 'domains' => 10], 'features' => ['Everything in Growth', 'Early access to new apps']],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Default store settings (money in paise)
    |--------------------------------------------------------------------------
    */

    'default_settings' => [
        'prices_include_tax' => true,
        'cod_enabled' => true,
        'cod_fee' => 0,
        'low_stock_threshold' => 5,
        'invoice_prefix' => 'INV-',
        'order_notification_email' => null,
        'default_gst_rate' => 18,
        // Shopper accounts: optional (guest or log in), required (log in to buy), off (guest only).
        'customer_accounts' => 'optional',
    ],

    'gst_rates' => [0, 5, 12, 18, 28],

    'states' => [
        'Andaman and Nicobar Islands', 'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar',
        'Chandigarh', 'Chhattisgarh', 'Dadra and Nagar Haveli and Daman and Diu', 'Delhi', 'Goa',
        'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jammu and Kashmir', 'Jharkhand', 'Karnataka',
        'Kerala', 'Ladakh', 'Lakshadweep', 'Madhya Pradesh', 'Maharashtra', 'Manipur', 'Meghalaya',
        'Mizoram', 'Nagaland', 'Odisha', 'Puducherry', 'Punjab', 'Rajasthan', 'Sikkim',
        'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal',
    ],

    /*
    |--------------------------------------------------------------------------
    | Onboarding options
    |--------------------------------------------------------------------------
    */

    'onboarding' => [
        'selling_stages' => [
            'not_started' => "I'm just starting out",
            'social' => 'I sell on Instagram or WhatsApp',
            'offline' => 'I have a physical shop',
            'online' => 'I already sell on another website or marketplace',
        ],

        'categories' => [
            'fashion' => 'Fashion & apparel',
            'beauty' => 'Beauty & personal care',
            'electronics' => 'Electronics & accessories',
            'food' => 'Food & beverages',
            'restaurant' => 'Restaurant or cafe',
            'home' => 'Home & living',
            'jewellery' => 'Jewellery & accessories',
            'health' => 'Health & wellness',
            'kids' => 'Kids & toys',
            'auto' => 'Auto parts',
            'other' => 'Something else',
        ],

        'revenue_bands' => [
            'none' => 'Not selling yet',
            'under_50k' => 'Under ₹50,000 a month',
            '50k_5l' => '₹50,000 to ₹5 lakh a month',
            '5l_25l' => '₹5 lakh to ₹25 lakh a month',
            'over_25l' => 'Over ₹25 lakh a month',
        ],
    ],

];
