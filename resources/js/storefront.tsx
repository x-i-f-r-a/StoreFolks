import { createInertiaApp } from '@inertiajs/react';

// Storefront entry. Deliberately separate from the admin app: it loads none of
// the admin layouts, sidebar or toast code, so merchant stores stay light.
void createInertiaApp({
    pages: './storefront/pages',
    layout: () => null,
    strictMode: true,
    progress: false,
});
