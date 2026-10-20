import { Link } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';

import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import { billing, importExport as importExportIndex } from '@/routes/settings';
import { index as domainsIndex } from '@/routes/settings/domains';
import { edit as editPayments } from '@/routes/settings/payments';
import { index as shippingIndex } from '@/routes/settings/shipping';
import { edit as editStore } from '@/routes/settings/store';
import type { NavItem } from '@/types';

/** Settings are grouped by what they are about, so a merchant can tell store settings from personal ones. */
const groups: { label: string; items: NavItem[] }[] = [
    {
        label: 'Your store',
        items: [
            { title: 'Store details', href: editStore(), icon: null },
            { title: 'Payments and accounts', href: editPayments(), icon: null },
            { title: 'Shipping', href: shippingIndex(), icon: null },
            { title: 'Language and currency', href: '/settings/locale', icon: null },
            { title: 'Domains', href: domainsIndex(), icon: null },
            { title: 'Billing', href: billing(), icon: null },
            { title: 'Import and export', href: importExportIndex(), icon: null },
        ],
    },
    {
        label: 'You',
        items: [
            { title: 'Profile', href: edit(), icon: null },
            { title: 'Security', href: editSecurity(), icon: null },
            { title: 'Appearance', href: editAppearance(), icon: null },
        ],
    },
];

export default function SettingsLayout({ children }: PropsWithChildren) {
    const { isCurrentOrParentUrl } = useCurrentUrl();

    return (
        <div className="mx-auto w-full max-w-6xl p-4 sm:p-6 lg:p-8">
            <header className="mb-6">
                <h1 className="font-display text-[1.75rem] font-semibold tracking-tight sm:text-3xl">Settings</h1>
                <p className="mt-1 text-sm text-muted-foreground">Your store, and your own account.</p>
            </header>

            <div className="flex flex-col gap-6 lg:flex-row lg:gap-10">
                <aside className="lg:w-52 lg:shrink-0">
                    <nav aria-label="Settings" className="flex gap-6 overflow-x-auto pb-1 lg:sticky lg:top-20 lg:flex-col lg:gap-5 lg:overflow-visible">
                        {groups.map((g) => (
                            <div key={g.label} className="shrink-0">
                                <p className="mb-1.5 px-2.5 text-[10px] font-semibold tracking-[0.14em] text-muted-foreground uppercase">{g.label}</p>
                                <ul className="flex gap-1 lg:flex-col">
                                    {g.items.map((item) => {
                                        const active = isCurrentOrParentUrl(item.href);

                                        return (
                                            <li key={toUrl(item.href)}>
                                                <Link
                                                    href={item.href}
                                                    aria-current={active ? 'page' : undefined}
                                                    className={cn(
                                                        'block rounded-md px-2.5 py-1.5 text-sm font-medium whitespace-nowrap transition-colors duration-150 outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                                        active ? 'bg-foreground text-background' : 'text-muted-foreground hover:bg-accent hover:text-foreground',
                                                    )}
                                                >
                                                    {item.title}
                                                </Link>
                                            </li>
                                        );
                                    })}
                                </ul>
                            </div>
                        ))}
                    </nav>
                </aside>

                <div className="min-w-0 flex-1">
                    <section className="max-w-3xl space-y-6">{children}</section>
                </div>
            </div>
        </div>
    );
}
