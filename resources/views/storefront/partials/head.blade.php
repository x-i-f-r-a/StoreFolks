{{-- Title, description, canonical, robots, sharing tags and structured data. One place for the React storefront and for template themes. --}}
@php
            $props = $props ?? [];
            // Pages without a storefront page record (the 404 page) still get a title and stay out of search results.
            $seo = $props['seo'] ?? ['title' => $props['store']['name'] ?? '', 'robots' => 'noindex, follow'];
        @endphp
        <title>{{ $seo['title'] ?? '' }}</title>
        @if (! empty($seo['description']))
            <meta name="description" content="{{ $seo['description'] }}">
        @endif
        <meta name="robots" content="{{ $seo['robots'] ?? 'index, follow' }}">
        @if (! empty($seo['canonical']))
            <link rel="canonical" href="{{ $seo['canonical'] }}">
        @endif
        @if (! empty($seo['verification']))
            <meta name="google-site-verification" content="{{ $seo['verification'] }}">
        @endif

        @if (! empty($seo['canonical']))
            {{-- Link previews on WhatsApp, Facebook, Instagram and X. --}}
            <meta property="og:site_name" content="{{ $seo['siteName'] ?? '' }}">
            <meta property="og:type" content="{{ $seo['type'] ?? 'website' }}">
            <meta property="og:title" content="{{ $seo['title'] }}">
            <meta property="og:url" content="{{ $seo['canonical'] }}">
            <meta property="og:locale" content="en_IN">
            @if (! empty($seo['description']))
                <meta property="og:description" content="{{ $seo['description'] }}">
            @endif
            @if (! empty($seo['image']))
                <meta property="og:image" content="{{ $seo['image'] }}">
            @endif
            @if (! empty($seo['price']))
                <meta property="product:price:amount" content="{{ $seo['price'] }}">
                <meta property="product:price:currency" content="INR">
            @endif
            <meta name="twitter:card" content="{{ ! empty($seo['image']) ? 'summary_large_image' : 'summary' }}">
            <meta name="twitter:title" content="{{ $seo['title'] }}">
            @if (! empty($seo['description']))
                <meta name="twitter:description" content="{{ $seo['description'] }}">
            @endif
            @if (! empty($seo['image']))
                <meta name="twitter:image" content="{{ $seo['image'] }}">
            @endif
        @endif

        @foreach ($seo['jsonLd'] ?? [] as $ld)
            <script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        @endforeach

        @if (! empty($props['fonts']['url']))
            <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
            <link rel="stylesheet" data-sf-fonts href="{{ $props['fonts']['url'] }}">
        @endif
