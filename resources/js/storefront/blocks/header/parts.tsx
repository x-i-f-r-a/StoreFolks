import { router } from '@inertiajs/react';
import { ChevronDown, Menu, Search, ShoppingBag, UserRound, X } from 'lucide-react';
import { createPortal } from 'react-dom';
import { useEffect, useState } from 'react';

import { LocaleList } from '../../components/locale-switcher';
import { cx, Img, openCartDrawer, SfLink } from '../../components/ui';
import { useStorefront } from '../../renderer/StorefrontContext';
import type { SfImageValue, SfLinkValue } from '../../types';
import { t } from '../../locale';

export type NavItem = {
    label: string;
    link: SfLinkValue;
    children?: { label: string; link: SfLinkValue }[];
    feature?: { image?: SfImageValue; heading?: string; link?: SfLinkValue };
};

export type HeaderProps = {
    logoText?: string;
    logo?: SfImageValue;
    links: NavItem[];
    showSearch?: boolean;
    searchPlaceholder?: string;
};

export function Logo({ props, className }: { props: HeaderProps; className?: string }) {
    return (
        <SfLink link={{ kind: 'home', href: '/' }} className={cx('inline-flex shrink-0 items-center', className)}>
            {props.logo?.url ? <Img image={props.logo} ratio="h-9 w-auto sm:h-10" className="!w-auto object-contain" alt={props.logoText || 'Home'} priority /> : <span className="sf-heading text-xl sm:text-2xl">{props.logoText || 'Home'}</span>}
        </SfLink>
    );
}

export function SearchForm({ placeholder = 'Search products', className, autoFocus }: { placeholder?: string; className?: string; autoFocus?: boolean }) {
    return (
        <form
            role="search"
            className={cx('relative', className)}
            onSubmit={(e) => {
                e.preventDefault();
                const q = new FormData(e.currentTarget).get('q');
                router.get('/search', q ? { q: String(q) } : {});
            }}
        >
            <label htmlFor="sf-search" className="sr-only">
                {t('Search')}
            </label>
            <Search className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-sf-muted" aria-hidden="true" />
            <input
                id="sf-search"
                name="q"
                type="search"
                autoFocus={autoFocus}
                placeholder={placeholder}
                className="h-11 w-full rounded-full border border-current/15 bg-sf-subtle/70 pr-4 pl-10 text-sm text-sf-ink outline-none transition focus:border-sf-brand focus:bg-sf-surface focus:ring-2 focus:ring-sf-brand/25"
            />
        </form>
    );
}

/** The bag icon. It opens the cart drawer; on the cart and checkout pages it just goes there. */
/** Login icon for shoppers, or a link to their account once logged in. Hidden when the store has no accounts. */
export function AccountButton() {
    const { customer } = useStorefront();

    if (customer?.accounts === 'off') {
        return null;
    }

    const name = customer?.name;

    return (
        <a href={name ? '/account' : '/account/login'} className="inline-flex size-11 items-center justify-center gap-2 rounded-full hover:bg-sf-subtle">
            <UserRound className="size-[22px]" aria-hidden="true" />
            <span className="sr-only">{name ? `Your account, ${name}` : 'Log in'}</span>
        </a>
    );
}

export function CartButton() {
    const { cartCount } = useStorefront();

    return (
        <a
            href="/cart"
            onClick={(e) => {
                if (!['/cart', '/checkout'].includes(window.location.pathname)) {
                    e.preventDefault();
                    openCartDrawer();
                }
            }}
            className="relative inline-flex size-11 items-center justify-center rounded-full hover:bg-sf-subtle"
        >
            <ShoppingBag className="size-[22px]" aria-hidden="true" />
            <span className="sr-only">
                Cart, {cartCount} {cartCount === 1 ? 'item' : 'items'}
            </span>
            {cartCount > 0 && (
                <span aria-hidden="true" className="absolute top-0.5 right-0.5 flex min-w-[1.15rem] items-center justify-center rounded-full bg-sf-brand px-1 text-[11px] leading-[1.15rem] font-bold text-sf-brand-contrast">
                    {cartCount}
                </span>
            )}
        </a>
    );
}

export function MenuButton({ onClick, className }: { onClick: () => void; className?: string }) {
    return (
        <button type="button" onClick={onClick} aria-label={t('Open menu')} className={cx('inline-flex size-11 items-center justify-center rounded-full hover:bg-sf-subtle', className)}>
            <Menu className="size-6" />
        </button>
    );
}

/** Menu drawer for phones (and the minimal header on every screen). */
export function MenuDrawer({ props, open, onClose }: { props: HeaderProps; open: boolean; onClose: () => void }) {
    const [expanded, setExpanded] = useState<number | null>(null);
    // The sticky header uses backdrop-filter, which would trap a fixed drawer inside the header's box.
    // Rendering into the theme root keeps it full screen (and works inside the editor's iframe).
    const [root, setRoot] = useState<Element | null>(null);

    useEffect(() => {
        if (!open) {
            return;
        }

        const key = (e: KeyboardEvent) => e.key === 'Escape' && onClose();
        window.addEventListener('keydown', key);

        return () => window.removeEventListener('keydown', key);
    }, [open, onClose]);

    const anchor = <span ref={(el) => setRoot(el?.closest('[data-sf-root]') ?? el?.ownerDocument.body ?? null)} hidden />;

    if (!open || !root) {
        return anchor;
    }

    return (
        <>
            {anchor}
            {createPortal(drawer(), root)}
        </>
    );

    function drawer() {
        return (
            <div className="fixed inset-0 z-[60] flex" role="dialog" aria-modal="true" aria-label={t('Menu')}>
                <button type="button" aria-label={t('Close menu')} className="absolute inset-0 bg-black/45" onClick={onClose} />
                <nav className="relative flex h-full w-[86%] max-w-sm animate-sf-fade flex-col bg-sf-surface text-sf-ink shadow-2xl">
                    <div className="flex items-center justify-between border-b border-current/10 px-4 py-3">
                        <Logo props={props} />
                        <button type="button" onClick={onClose} aria-label={t('Close menu')} className="inline-flex size-10 items-center justify-center rounded-full hover:bg-sf-subtle">
                            <X className="size-5" />
                        </button>
                    </div>
                    {props.showSearch !== false && (
                        <div className="px-4 pt-4">
                            <SearchForm placeholder={props.searchPlaceholder} />
                        </div>
                    )}
                    <ul className="flex-1 overflow-y-auto px-2 py-3">
                        {props.links.map((l, i) => (
                            <li key={i}>
                                {l.children?.length ? (
                                    <>
                                        <button
                                            type="button"
                                            aria-expanded={expanded === i}
                                            onClick={() => setExpanded(expanded === i ? null : i)}
                                            className="flex w-full items-center justify-between rounded-sf px-3 py-3.5 text-left text-base font-semibold hover:bg-sf-subtle"
                                        >
                                            {l.label}
                                            <ChevronDown className={cx('size-4 transition-transform', expanded === i && 'rotate-180')} />
                                        </button>
                                        {expanded === i && (
                                            <ul className="mb-2 ml-3 border-l border-current/10 pl-3">
                                                <li>
                                                    <SfLink link={l.link} className="block rounded-sf px-3 py-2.5 text-sm font-medium text-sf-brand-text">
                                                        <span onClick={onClose}>Shop all {l.label}</span>
                                                    </SfLink>
                                                </li>
                                                {l.children.map((c, j) => (
                                                    <li key={j}>
                                                        <SfLink link={c.link} className="block rounded-sf px-3 py-2.5 text-sm hover:bg-sf-subtle">
                                                            <span onClick={onClose}>{c.label}</span>
                                                        </SfLink>
                                                    </li>
                                                ))}
                                            </ul>
                                        )}
                                    </>
                                ) : (
                                    <SfLink link={l.link} className="block rounded-sf px-3 py-3.5 text-base font-semibold hover:bg-sf-subtle">
                                        <span onClick={onClose}>{l.label}</span>
                                    </SfLink>
                                )}
                            </li>
                        ))}
                    </ul>
                    <LocaleList />
                </nav>
            </div>
        );
    }
}

/**
 * Desktop navigation. Items with children open a dropdown; with "mega" the
 * panel spans the page and can show a featured image. Opens on hover and on
 * keyboard focus, so it works for everyone.
 */
export function DesktopNav({ links, mega = false, className }: { links: NavItem[]; mega?: boolean; className?: string }) {
    return (
        <ul className={cx('hidden items-center gap-1 lg:flex', className)}>
            {links.map((l, i) => (
                <li key={i} className={cx('group', !mega && 'relative')}>
                    <SfLink link={l.link} className="inline-flex items-center gap-1 rounded-full px-3.5 py-2.5 text-sm font-semibold tracking-wide hover:bg-sf-subtle">
                        {l.label}
                        {l.children?.length ? <ChevronDown className="size-3.5 opacity-60 transition-transform group-hover:rotate-180" /> : null}
                    </SfLink>

                    {l.children?.length ? (
                        <div
                            className={cx(
                                'invisible absolute z-40 translate-y-1 border border-current/10 bg-sf-surface text-sf-ink opacity-0 shadow-xl transition-all duration-150 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100',
                                mega ? 'inset-x-0 top-full' : 'top-full left-0 min-w-56 rounded-sf-lg p-2',
                            )}
                        >
                            {mega ? (
                                <div className="sf-container grid grid-cols-[1fr_16rem] gap-10 py-8">
                                    <ul className="grid grid-cols-3 gap-x-8 gap-y-1">
                                        {l.children.map((c, j) => (
                                            <li key={j}>
                                                <SfLink link={c.link} className="block rounded-sf px-2 py-2 text-sm hover:bg-sf-subtle hover:text-sf-brand-text">
                                                    {c.label}
                                                </SfLink>
                                            </li>
                                        ))}
                                    </ul>
                                    {l.feature?.heading || l.feature?.image ? (
                                        <SfLink link={l.feature?.link ?? l.link} className="group/feat block overflow-hidden rounded-sf-lg bg-sf-subtle">
                                            <Img image={l.feature?.image} ratio="aspect-[4/3]" />
                                            {l.feature?.heading && <span className="block p-3 text-sm font-semibold">{l.feature.heading}</span>}
                                        </SfLink>
                                    ) : (
                                        <div />
                                    )}
                                </div>
                            ) : (
                                <ul>
                                    {l.children.map((c, j) => (
                                        <li key={j}>
                                            <SfLink link={c.link} className="block rounded-sf px-3 py-2 text-sm hover:bg-sf-subtle">
                                                {c.label}
                                            </SfLink>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    ) : null}
                </li>
            ))}
        </ul>
    );
}
