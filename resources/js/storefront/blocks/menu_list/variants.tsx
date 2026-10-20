import { Link, router } from '@inertiajs/react';
import { Minus, Plus, Search, ShoppingBag } from 'lucide-react';
import type { ReactNode } from 'react';
import { useEffect, useMemo, useState } from 'react';

import { Container, cx, Heading, Img, openCartDrawer, rupees } from '../../components/ui';
import { useStorefront } from '../../renderer/StorefrontContext';
import type { BlockProps, ProductCardData, SectionData } from '../../types';
import { t } from '../../locale';
import type { MenuListProps } from './index';

type Section = {
    id: number | null;
    title: string;
    products: ProductCardData[];
};

const anchor = (s: Section, i: number) => `menu-${s.id ?? `more${i}`}`;

/** The red, green or brown square on a dish, as on food packaging in India. Shown only on dishes that are tagged. */
function Diet({ diet }: { diet?: ProductCardData['diet'] }) {
    if (!diet) return null;

    const colour = diet === 'veg' ? 'border-green-600 text-green-600' : diet === 'egg' ? 'border-amber-600 text-amber-600' : 'border-red-600 text-red-600';

    return (
        <span role="img" aria-label={diet === 'veg' ? 'Vegetarian' : diet === 'egg' ? 'Contains egg' : 'Non-vegetarian'} className={cx('inline-flex size-4 shrink-0 items-center justify-center rounded-[3px] border-2 bg-white', colour)}>
            <span className="size-2 rounded-full bg-current" />
        </span>
    );
}

/** How many of each dish are in the cart, so a dish already added shows a stepper instead of Add. */
function useQuantities() {
    const { cartQuote } = useStorefront();

    return useMemo(() => new Map((cartQuote?.lines ?? []).map((l) => [l.variantId, l.qty] as const)), [cartQuote]);
}

// Taps are sent one after another: a second request while the first is running would cancel it, or fight it for the database.
let queue: Promise<unknown> = Promise.resolve();
const send = (url: string, data: Record<string, number>) => {
    queue = queue.then(
        () =>
            new Promise<void>((done) =>
                router.post(url, data, {
                    preserveScroll: true,
                    preserveState: true,
                    onFinish: () => done(),
                }),
            ),
    );
};
const addOne = (variantId: number) => send('/cart/add', { variant_id: variantId, quantity: 1 });
const setQty = (variantId: number, quantity: number) => send('/cart/update', { variant_id: variantId, quantity });

/** Add; then a stepper. A dish with sizes says Choose and opens the dish. Sold out says so. */
function AddButton({ p, qty, className }: { p: ProductCardData; qty: number; className?: string }) {
    if (!p.inStock) {
        return <span className="text-xs font-semibold text-sf-muted">Sold out</span>;
    }

    if (p.variantId === null) {
        return (
            <Link href={p.href} className={cx('sf-btn sf-btn-secondary !min-h-0 bg-sf-surface px-4 py-1.5 text-sm', className)}>
                Choose
            </Link>
        );
    }

    if (qty > 0) {
        const id = p.variantId;

        return (
            <span className={cx('inline-flex items-center rounded-sf bg-sf-brand text-sf-brand-contrast shadow-sm', className)}>
                <button type="button" aria-label={`One less ${p.title}`} onClick={() => setQty(id, qty - 1)} className="px-2.5 py-1.5">
                    <Minus className="size-4" aria-hidden="true" />
                </button>
                <span className="min-w-5 text-center text-sm font-semibold tabular-nums" aria-live="polite">
                    {qty}
                </span>
                <button type="button" aria-label={`One more ${p.title}`} onClick={() => addOne(id)} className="px-2.5 py-1.5">
                    <Plus className="size-4" aria-hidden="true" />
                </button>
            </span>
        );
    }

    return (
        <button type="button" aria-label={`Add ${p.title} to cart`} onClick={() => addOne(p.variantId as number)} className={cx('sf-btn sf-btn-primary sf-btn-solid !min-h-0 gap-1 px-4 py-1.5 text-sm', className)}>
            <Plus className="size-4" aria-hidden="true" /> Add
        </button>
    );
}

const Price = ({ p, className }: { p: ProductCardData; className?: string }) => (
    <span className={cx('tabular-nums', className)}>
        <span className="font-semibold">{p.price > 0 ? rupees(p.price) : ''}</span>
        {p.compareAt && p.compareAt > p.price && <span className="ml-1.5 text-sm text-sf-muted line-through">{rupees(p.compareAt)}</span>}
    </span>
);

/** Delivery, takeaway or dine-in (with a table). Only there when the restaurant app is on. */
function ModeBar({ mode }: { mode: NonNullable<SectionData['mode']> }) {
    const [table, setTable] = useState(mode.table ?? '');
    const choose = (type: string, tableName: string | null = null) => router.post('/restaurant/order-type', { type, table: tableName }, { preserveScroll: true, preserveState: true });

    return (
        <div className="mb-5 flex flex-wrap items-center gap-x-4 gap-y-3 rounded-sf-lg border border-current/10 bg-sf-subtle px-4 py-3">
            <div role="radiogroup" aria-label="How would you like your order?" className="inline-flex rounded-full bg-sf-surface p-1 shadow-sm">
                {mode.types.map((t) => (
                    <button
                        key={t.key}
                        type="button"
                        role="radio"
                        aria-checked={mode.type === t.key}
                        onClick={() => choose(t.key, t.key === 'dine_in' ? table || null : null)}
                        className={cx('rounded-full px-4 py-1.5 text-sm font-semibold transition-colors', mode.type === t.key ? 'bg-sf-ink text-sf-surface' : 'text-sf-muted hover:text-sf-ink')}
                    >
                        {t.label}
                    </button>
                ))}
            </div>
            {mode.type === 'dine_in' && (
                <form
                    className="flex items-center gap-2"
                    onSubmit={(e) => {
                        e.preventDefault();
                        choose('dine_in', table);
                    }}
                >
                    <label className="text-sm font-medium" htmlFor="menu-table">
                        Table
                    </label>
                    <input
                        id="menu-table"
                        value={table}
                        maxLength={12}
                        onChange={(e) => setTable(e.target.value)}
                        onBlur={() => table !== (mode.table ?? '') && choose('dine_in', table)}
                        placeholder="No."
                        className="h-9 w-20 rounded-sf border border-current/20 bg-sf-surface px-2.5 text-sm text-sf-ink outline-none focus-visible:border-sf-ink"
                    />
                    {mode.table && <span className="text-sm text-sf-muted">Table {mode.table} saved</span>}
                </form>
            )}
            <p className="text-sm text-sf-muted sm:ml-auto">
                {mode.type === 'delivery' ? 'Delivered to your door' : mode.type === 'takeaway' ? 'You collect it at the restaurant' : 'We bring it to your table'}
                {mode.eta && ` · about ${mode.eta}`}
            </p>
        </div>
    );
}

/** The order so far, beside the menu on a wide screen. */
function CartPanel() {
    const { cartQuote } = useStorefront();
    const lines = cartQuote?.lines ?? [];

    return (
        <aside aria-label="Your order" className="hidden lg:sticky lg:block" style={{ top: 'calc(var(--sf-sticky-top, 4rem) + 1rem)' }}>
            <div className="rounded-sf-lg border border-current/10 bg-sf-surface p-4 shadow-sm">
                <h3 className="mb-3 flex items-center gap-2 font-semibold">
                    <ShoppingBag className="size-4" aria-hidden="true" /> Your order
                </h3>
                {lines.length === 0 ? (
                    <p className="py-6 text-center text-sm text-sf-muted">Your cart is empty. Add something tasty.</p>
                ) : (
                    <>
                        <ul className="grid gap-3">
                            {lines.map((l) => (
                                <li key={l.variantId} className="flex items-center gap-2 text-sm">
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate font-medium">{l.title}</span>
                                        {l.variantTitle && <span className="block text-xs text-sf-muted">{l.variantTitle}</span>}
                                    </span>
                                    <span className="inline-flex items-center rounded-sf border border-current/20">
                                        <button type="button" aria-label={`One less ${l.title}`} onClick={() => setQty(l.variantId, l.qty - 1)} className="px-2 py-1">
                                            <Minus className="size-3.5" aria-hidden="true" />
                                        </button>
                                        <span className="min-w-5 text-center tabular-nums">{l.qty}</span>
                                        <button type="button" aria-label={`One more ${l.title}`} onClick={() => l.qty < l.maxQty && addOne(l.variantId)} className="px-2 py-1">
                                            <Plus className="size-3.5" aria-hidden="true" />
                                        </button>
                                    </span>
                                    <span className="w-16 text-right tabular-nums">{rupees(l.total)}</span>
                                </li>
                            ))}
                        </ul>
                        <p className="mt-4 flex items-center justify-between border-t border-current/10 pt-3 font-semibold">
                            <span>Subtotal</span>
                            <span className="tabular-nums">{rupees(cartQuote?.subtotal ?? 0)}</span>
                        </p>
                        <p className="mt-1 text-xs text-sf-muted">Taxes and any delivery charge are added at checkout.</p>
                        <Link href="/checkout" className="sf-btn sf-btn-primary sf-btn-solid mt-3 w-full justify-center">
                            Checkout
                        </Link>
                    </>
                )}
            </div>
        </aside>
    );
}

/** On a phone the cart is one tap away at the bottom of the screen. */
function CartBar() {
    const { cartQuote } = useStorefront();
    const count = cartQuote?.count ?? 0;

    if (count === 0) return null;

    return (
        <div className="pointer-events-none fixed inset-x-0 bottom-0 z-30 p-3 lg:hidden">
            <button type="button" onClick={openCartDrawer} className="sf-btn sf-btn-primary sf-btn-solid pointer-events-auto w-full justify-between shadow-xl">
                <span>
                    {count} item{count === 1 ? '' : 's'}
                </span>
                <span className="flex items-center gap-2 tabular-nums">
                    {rupees(cartQuote?.subtotal ?? 0)} <ShoppingBag className="size-4" aria-hidden="true" />
                </span>
            </button>
        </div>
    );
}

/**
 * The frame every look shares: heading, the order type, a sticky bar with the sections and a search box, and the sections.
 * With `rail` the sections sit on the left and the cart on the right (wide screens), like a restaurant ordering page.
 */
function Shell({ props, data, rail = false, render }: { props: MenuListProps; data: BlockProps<MenuListProps>['data']; rail?: boolean; render: (s: Section, index: number, qty: Map<number, number>) => ReactNode }) {
    const all = (data?.menu ?? []) as Section[];
    const mode = data?.mode;
    const qty = useQuantities();
    const [query, setQuery] = useState('');
    const [vegOnly, setVegOnly] = useState(false);
    const [active, setActive] = useState(0);
    const q = query.trim().toLowerCase();
    const anyDiet = all.some((s) => s.products.some((p) => p.diet));

    const sections = useMemo(
        () =>
            all
                .map((s) => ({
                    ...s,
                    products: s.products.filter((p) => (!q || `${p.title} ${p.excerpt ?? ''}`.toLowerCase().includes(q)) && (!vegOnly || p.diet === 'veg')),
                }))
                .filter((s) => s.products.length > 0),
        [all, q, vegOnly],
    );

    useEffect(() => {
        if (typeof IntersectionObserver === 'undefined') return;

        const seen = new Map<Element, number>();
        const io = new IntersectionObserver(
            (entries) => {
                entries.forEach((e) => (e.isIntersecting ? seen.set(e.target, e.boundingClientRect.top) : seen.delete(e.target)));
                const first = [...seen.entries()].sort((a, b) => a[1] - b[1])[0];

                if (first) setActive(Number((first[0] as HTMLElement).dataset.index ?? 0));
            },
            { rootMargin: '-120px 0px -60% 0px' },
        );
        document.querySelectorAll('[data-menu-section]').forEach((el) => io.observe(el));

        return () => io.disconnect();
    }, [sections]);

    if (all.length === 0) {
        return null;
    }

    const jump = (s: Section, i: number) => document.getElementById(anchor(s, i))?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    const search = (cls: string) => (
        <label className={cx('relative', cls)}>
            <span className="sr-only">Search the menu</span>
            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-sf-muted" aria-hidden="true" />
            <input
                type="search"
                value={query}
                onChange={(e) => setQuery(e.target.value)}
                placeholder="Search dishes"
                className="h-9 w-full rounded-full border border-current/15 bg-sf-surface pr-3 pl-9 text-base text-sf-ink outline-none focus-visible:border-sf-ink sm:text-sm"
            />
        </label>
    );
    const vegToggle = anyDiet && (
        <button
            type="button"
            role="switch"
            aria-checked={vegOnly}
            onClick={() => setVegOnly(!vegOnly)}
            className={cx('inline-flex shrink-0 items-center gap-2 rounded-full border px-3 py-1.5 text-sm font-semibold', vegOnly ? 'border-green-600 bg-green-50 text-green-800' : 'border-current/15')}
        >
            <Diet diet="veg" /> Veg only
        </button>
    );

    const body = (
        <div className="grid gap-10 sm:gap-12">
            {sections.length === 0 && <p className="py-10 text-center text-sf-muted">No dishes match.</p>}
            {sections.map((s, i) => (
                <section key={anchor(s, i)} id={anchor(s, i)} data-menu-section data-index={i} className="scroll-mt-40">
                    <h3 className="mb-3 font-[family-name:var(--sf-font-heading)] text-xl font-semibold sm:mb-4 sm:text-2xl">{s.title}</h3>
                    {render(s, i, qty)}
                </section>
            ))}
        </div>
    );

    return (
        <Container>
            {(props.heading || props.subheading) && (
                <div className="mb-5 sm:mb-7">
                    {props.heading && <Heading level={2}>{props.heading}</Heading>}
                    {props.subheading && <p className="mt-2 text-base text-sf-muted">{props.subheading}</p>}
                </div>
            )}

            {data?.active && (
                <a href={data.active.href} className="mb-5 flex flex-wrap items-center gap-x-3 gap-y-1 rounded-sf-lg border border-current/10 bg-sf-brand/10 px-4 py-3 text-sm">
                    <span className="size-2 animate-pulse rounded-full bg-sf-brand" aria-hidden="true" />
                    <span className="font-semibold">
                        {t('Your order')} #{data.active.number}: {t(data.active.label)}
                    </span>
                    <span className="font-semibold underline sm:ml-auto">{t('Track order')}</span>
                </a>
            )}

            {mode && mode.types.length > 0 && <ModeBar mode={mode} />}

            <div className={cx('sticky z-20 -mx-4 mb-6 border-b border-current/10 bg-sf-surface/95 px-4 py-2.5 backdrop-blur-md sm:mx-0 sm:px-0', rail && 'lg:hidden')} style={{ top: 'var(--sf-sticky-top, 4rem)' }}>
                <div className="flex items-center gap-3">
                    <nav aria-label="Menu sections" className="sf-scroller flex min-w-0 flex-1 gap-2 overflow-x-auto">
                        {sections.map((s, i) => (
                            <a
                                key={anchor(s, i)}
                                href={`#${anchor(s, i)}`}
                                onClick={(e) => {
                                    e.preventDefault();
                                    jump(s, i);
                                }}
                                className={cx('shrink-0 rounded-full px-4 py-1.5 text-sm font-semibold whitespace-nowrap transition-colors', i === active ? 'bg-sf-ink text-sf-surface' : 'bg-sf-subtle text-sf-ink hover:bg-sf-ink/10')}
                            >
                                {s.title}
                            </a>
                        ))}
                    </nav>
                    {search('hidden w-48 shrink-0 sm:block')}
                </div>
                <div className="mt-2 flex items-center gap-2 sm:hidden">
                    {search('block flex-1')}
                    {vegToggle}
                </div>
                {anyDiet && <div className="mt-2 hidden sm:block">{vegToggle}</div>}
            </div>

            {rail ? (
                <div className="grid items-start gap-8 lg:grid-cols-[12.5rem_minmax(0,1fr)_21rem]">
                    <nav
                        aria-label="Menu sections"
                        className="hidden lg:sticky lg:block"
                        style={{
                            top: 'calc(var(--sf-sticky-top, 4rem) + 1rem)',
                        }}
                    >
                        {search('mb-3 block')}
                        {anyDiet && <div className="mb-3">{vegToggle}</div>}
                        <ul className="grid gap-0.5">
                            {sections.map((s, i) => (
                                <li key={anchor(s, i)}>
                                    <a
                                        href={`#${anchor(s, i)}`}
                                        onClick={(e) => {
                                            e.preventDefault();
                                            jump(s, i);
                                        }}
                                        className={cx('flex items-center justify-between rounded-sf px-3 py-2 text-sm font-semibold transition-colors', i === active ? 'bg-sf-ink text-sf-surface' : 'hover:bg-sf-subtle')}
                                    >
                                        {s.title}
                                        <span className="text-xs font-normal opacity-70">{s.products.length}</span>
                                    </a>
                                </li>
                            ))}
                        </ul>
                    </nav>
                    <div className="min-w-0">{body}</div>
                    <CartPanel />
                </div>
            ) : (
                body
            )}
            <CartBar />
        </Container>
    );
}

function Row({ p, qty }: { p: ProductCardData; qty: number }) {
    return (
        <li className="flex gap-4 border-b border-current/10 py-4">
            <div className="min-w-0 flex-1">
                <div className="flex items-center gap-2">
                    <Diet diet={p.diet} />
                    <Link href={p.href} className="font-semibold leading-snug hover:underline">
                        {p.title}
                    </Link>
                </div>
                <Price p={p} className="mt-0.5 block" />
                {p.excerpt && <p className="mt-1.5 line-clamp-2 text-sm text-sf-muted">{p.excerpt}</p>}
            </div>
            <div className="relative w-24 shrink-0 sm:w-28">
                <Link href={p.href} tabIndex={-1} aria-hidden="true" className="block overflow-hidden rounded-sf-lg">
                    <Img image={p.image ? { url: p.image, alt: p.imageAlt } : null} ratio="aspect-square" />
                </Link>
                <div className="absolute inset-x-0 -bottom-3 flex justify-center">
                    <AddButton p={p} qty={qty} className="shadow-md" />
                </div>
            </div>
        </li>
    );
}

const inCart = (qty: Map<number, number>, p: ProductCardData) => (p.variantId ? (qty.get(p.variantId) ?? 0) : 0);

/** One row per dish: name, a short description and the price on the left; the picture and Add button on the right. */
export function Rows({ props, data }: BlockProps<MenuListProps>) {
    return (
        <Shell
            props={props}
            data={data}
            render={(s, _i, qty) => (
                <ul className="grid gap-x-8 sm:grid-cols-2">
                    {s.products.map((p) => (
                        <Row key={p.id} p={p} qty={inCart(qty, p)} />
                    ))}
                </ul>
            )}
        />
    );
}

/** Like an ordering page: sections on the left, dishes in the middle, your order on the right. */
export function Ordering({ props, data }: BlockProps<MenuListProps>) {
    return (
        <Shell
            props={props}
            data={data}
            rail
            render={(s, _i, qty) => (
                <ul>
                    {s.products.map((p) => (
                        <Row key={p.id} p={p} qty={inCart(qty, p)} />
                    ))}
                </ul>
            )}
        />
    );
}

/** Dishes as cards with a big picture beside the words, two across. */
export function Photos({ props, data }: BlockProps<MenuListProps>) {
    return (
        <Shell
            props={props}
            data={data}
            render={(s, _i, qty) => (
                <ul className="grid gap-4 sm:grid-cols-2">
                    {s.products.map((p) => (
                        <li key={p.id} className="flex overflow-hidden rounded-sf-lg border border-current/10 bg-sf-surface">
                            <Link href={p.href} tabIndex={-1} aria-hidden="true" className="block w-32 shrink-0 sm:w-40">
                                <Img image={p.image ? { url: p.image, alt: p.imageAlt } : null} ratio="aspect-square h-full" />
                            </Link>
                            <div className="flex min-w-0 flex-1 flex-col p-3.5">
                                <div className="flex items-center gap-2">
                                    <Diet diet={p.diet} />
                                    <Link href={p.href} className="font-semibold leading-snug hover:underline">
                                        {p.title}
                                    </Link>
                                </div>
                                {p.excerpt && <p className="mt-1 line-clamp-2 text-sm text-sf-muted">{p.excerpt}</p>}
                                <div className="mt-auto flex items-center justify-between gap-2 pt-3">
                                    <Price p={p} />
                                    <AddButton p={p} qty={inCart(qty, p)} />
                                </div>
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        />
    );
}

/** A printed menu: the name, a dotted line and the price, with the description underneath. No pictures. */
export function Elegant({ props, data }: BlockProps<MenuListProps>) {
    return (
        <Shell
            props={props}
            data={data}
            render={(s, _i, qty) => (
                <ul className="grid gap-x-14 gap-y-6 sm:grid-cols-2">
                    {s.products.map((p) => (
                        <li key={p.id}>
                            <div className="flex items-baseline gap-2">
                                <Diet diet={p.diet} />
                                <Link href={p.href} className="font-[family-name:var(--sf-font-heading)] text-lg font-semibold hover:underline">
                                    {p.title}
                                </Link>
                                <span aria-hidden="true" className="min-w-4 flex-1 translate-y-[-0.25em] border-b border-dotted border-current/40" />
                                <Price p={p} />
                            </div>
                            <div className="mt-1 flex items-start justify-between gap-4">
                                {p.excerpt ? <p className="line-clamp-2 text-sm text-sf-muted">{p.excerpt}</p> : <span />}
                                <AddButton p={p} qty={inCart(qty, p)} className="shrink-0" />
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        />
    );
}
