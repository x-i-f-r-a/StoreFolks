import { createInertiaApp } from '@inertiajs/react';

// Editor entry. Separate from the admin and storefront apps so each bundle
// carries only what it needs.
void createInertiaApp({
    pages: './editor/pages',
    layout: () => null,
    strictMode: false,
    progress: false,
});
