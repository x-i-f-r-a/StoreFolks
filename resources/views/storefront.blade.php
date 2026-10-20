<!DOCTYPE html>
<html lang="en-IN">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Merchant storefronts carry no platform branding: no platform title, icon or font. --}}
        @include('storefront.partials.head', ['props' => $page['props'] ?? []])

        @viteReactRefresh
        @vite(['resources/css/storefront.css', 'resources/js/storefront.tsx', "resources/js/storefront/pages/{$page['component']}.tsx"])
        <x-inertia::head />
    </head>
    <body>
        <x-inertia::app />
    </body>
</html>
