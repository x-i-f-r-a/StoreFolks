import { Link, router } from '@inertiajs/react';
import { Check, ChevronDown, ChevronRight } from 'lucide-react';

import { Container, cx, Heading, Img, ProductCard, rupees } from '../../components/ui';
import { useStorefront } from '../../renderer/StorefrontContext';
import type { BlockProps, ListingContext, ProductCardData } from '../../types';
import type { ProductListingProps } from './index';
import { t } from '../../locale';

const sorts = [
    ['newest', 'Newest'],
    ['price_asc', 'Price: low to high'],
    ['price_desc', 'Price: high to low'],
    ['title', 'Name'],
];

function useListing(): ListingContext | undefined {
    return useStorefront().context.listing;
}

function Header({ listing, props }: { listing: ListingContext; props: ProductListingProps }) {
    /** Reload with the current search, sort and filters, changing only what is passed. */
    const go = (change: Record<string, string | null>) => {
        const f = listing.filters;
        const merged: Record<string, string | null> = {
            q: listing.q,
            sort: listing.sort !== 'newest' ? listing.sort : null,
            stock: f?.stock ?? null,
            min: f?.min != null ? String(f.min) : null,
            max: f?.max != null ? String(f.max) : null,
            ...Object.fromEntries((listing.choices ?? []).map((c) => [c.key, c.value])),
            ...change,
        };
        const params = Object.fromEntries(Object.entries(merged).filter(([, v]) => v !== null && v !== '' && v !== undefined)) as Record<string, string>;

        router.get(listing.path, params, { preserveScroll: true });
    };
    const f = listing.filters;
    const filtered = !!(f?.stock || f?.min != null || f?.max != null || listing.choices?.some((c) => c.value));

    return (
        <div className="mb-6 sm:mb-8">
            <nav aria-label={t('Breadcrumb')} className="mb-3 flex items-center gap-1.5 text-xs text-sf-muted">
                <Link href="/" className="hover:text-sf-ink">
                    {t('Home')}
                </Link>
                <ChevronRight className="size-3" aria-hidden="true" />
                <span className="text-sf-ink">{listing.q !== null ? 'Search' : listing.title}</span>
            </nav>
            <Heading level={1} className="!text-[2rem] sm:!text-[2.75rem]">
                {listing.title}
            </Heading>
            {props.showDescription !== false && listing.description && <p className="mt-2 max-w-2xl text-sf-muted">{listing.description}</p>}

            {listing.q !== null && (
                <form
                    role="search"
                    className="mt-4 flex gap-2"
                    onSubmit={(e) => {
                        e.preventDefault();
                        const q = new FormData(e.currentTarget).get('q');
                        router.get('/search', q ? { q: String(q) } : {});
                    }}
                >
                    <input
                        name="q"
                        type="search"
                        defaultValue={listing.q}
                        aria-label={t('Search products')}
                        placeholder={t('Search products')}
                        className="h-12 min-w-0 flex-1 rounded-sf border border-current/25 bg-sf-surface px-3 text-base text-sf-ink"
                    />
                    <button type="submit" className="min-h-12 rounded-sf bg-sf-brand px-5 font-semibold text-sf-brand-contrast">
                        {t('Search')}
                    </button>
                </form>
            )}

            <div className="mt-6 flex flex-wrap items-center justify-between gap-x-4 gap-y-3 border-y border-current/10 py-3 text-sm">
                <div className="flex flex-wrap items-center gap-2">
                    <p className="mr-2 font-medium text-sf-muted">
                        {listing.total} {listing.total === 1 ? 'product' : 'products'}
                    </p>
                    <button
                        type="button"
                        aria-pressed={f?.stock === 'in'}
                        onClick={() => go({ stock: f?.stock === 'in' ? null : 'in' })}
                        className={cx(
                            'inline-flex h-10 cursor-pointer items-center gap-1.5 rounded-full border px-4 font-medium transition-colors',
                            f?.stock === 'in' ? 'border-sf-ink bg-sf-ink text-sf-surface' : 'border-current/20 hover:border-current/50',
                        )}
                    >
                        {f?.stock === 'in' && <Check className="size-3.5" />} In stock
                    </button>
                    <details className="group relative">
                        <summary
                            className={cx(
                                'inline-flex h-10 cursor-pointer list-none items-center gap-1.5 rounded-full border px-4 font-medium transition-colors marker:hidden [&::-webkit-details-marker]:hidden',
                                f?.min != null || f?.max != null ? 'border-sf-ink bg-sf-ink text-sf-surface' : 'border-current/20 hover:border-current/50',
                            )}
                        >
                            Price
                            {(f?.min != null || f?.max != null) && (
                                <span className="text-xs opacity-80">
                                    {f?.min != null ? `₹${f.min}` : '₹0'} - {f?.max != null ? `₹${f.max}` : 'any'}
                                </span>
                            )}
                            <ChevronDown className="size-3.5 transition-transform group-open:rotate-180" aria-hidden="true" />
                        </summary>
                        <form
                            className="absolute left-0 z-20 mt-2 w-64 rounded-sf-lg border border-current/10 bg-sf-surface p-4 text-sf-ink shadow-xl"
                            onSubmit={(e) => {
                                e.preventDefault();
                                const d = new FormData(e.currentTarget);
                                go({ min: String(d.get('min') ?? '').replace(/\D/g, '') || null, max: String(d.get('max') ?? '').replace(/\D/g, '') || null });
                            }}
                        >
                            <p className="mb-3 text-xs font-semibold tracking-wide text-sf-muted uppercase">{t('Price in rupees')}</p>
                            <div className="flex items-center gap-2">
                                <input name="min" inputMode="numeric" aria-label={t('Lowest price')} placeholder={t('Min')} defaultValue={f?.min ?? ''} className="h-10 w-full rounded-sf border border-current/20 bg-sf-surface px-3 text-sm" />
                                <span aria-hidden="true">-</span>
                                <input name="max" inputMode="numeric" aria-label={t('Highest price')} placeholder={t('Max')} defaultValue={f?.max ?? ''} className="h-10 w-full rounded-sf border border-current/20 bg-sf-surface px-3 text-sm" />
                            </div>
                            <button type="submit" className="sf-btn sf-btn-primary sf-btn-solid mt-3 !min-h-10 w-full">
                                {t('Apply')}
                            </button>
                        </form>
                    </details>
                    {(listing.choices ?? []).map((c) => (
                        <details key={c.key} className="group relative">
                            <summary
                                className={cx(
                                    'inline-flex h-10 cursor-pointer list-none items-center gap-1.5 rounded-full border px-4 font-medium transition-colors marker:hidden [&::-webkit-details-marker]:hidden',
                                    c.value ? 'border-sf-ink bg-sf-ink text-sf-surface' : 'border-current/20 hover:border-current/50',
                                )}
                            >
                                {t(c.label)}
                                {c.value && <span className="text-xs opacity-80">{c.options.find((o) => o.value === c.value)?.label}</span>}
                                <ChevronDown className="size-3.5 transition-transform group-open:rotate-180" aria-hidden="true" />
                            </summary>
                            <div className="absolute left-0 z-20 mt-2 w-56 rounded-sf-lg border border-current/10 bg-sf-surface p-2 text-sf-ink shadow-xl">
                                {c.options.map((o) => (
                                    <button
                                        key={o.value}
                                        type="button"
                                        aria-pressed={c.value === o.value}
                                        onClick={() => go({ [c.key]: c.value === o.value ? null : o.value })}
                                        className={cx('flex w-full cursor-pointer items-center justify-between rounded-sf px-3 py-2 text-left text-sm hover:bg-sf-subtle', c.value === o.value && 'font-semibold')}
                                    >
                                        {t(o.label)}
                                        {c.value === o.value && <Check className="size-4" aria-hidden="true" />}
                                    </button>
                                ))}
                            </div>
                        </details>
                    ))}
                    {filtered && (
                        <button type="button" onClick={() => go({ stock: null, min: null, max: null, ...Object.fromEntries((listing.choices ?? []).map((c) => [c.key, null])) })} className="cursor-pointer text-sf-muted underline underline-offset-4 hover:text-sf-ink">
                            {t('Clear filters')}
                        </button>
                    )}
                </div>
                {props.showSort !== false && listing.total > 1 && (
                    <label className="flex items-center gap-2">
                        <span className="text-sf-muted">{t('Sort by')}</span>
                        <select
                            value={listing.sort}
                            onChange={(e) => go({ sort: e.target.value })}
                            className="h-10 cursor-pointer rounded-full border border-current/20 bg-sf-surface px-4 font-medium text-sf-ink outline-none hover:border-current/50 focus-visible:ring-2 focus-visible:ring-sf-brand/40"
                        >
                            {sorts.map(([value, label]) => (
                                <option key={value} value={value}>
                                    {t(label)}
                                </option>
                            ))}
                        </select>
                    </label>
                )}
            </div>
        </div>
    );
}

function Pager({ listing }: { listing: ListingContext }) {
    if (listing.lastPage <= 1) {
        return null;
    }

    const href = (page: number) => {
        const params = new URLSearchParams();

        if (listing.q) {
            params.set('q', listing.q);
        }

        if (listing.sort !== 'newest') {
            params.set('sort', listing.sort);
        }

        if (listing.filters?.stock) {
            params.set('stock', 'in');
        }

        if (listing.filters?.min != null) {
            params.set('min', String(listing.filters.min));
        }

        if (listing.filters?.max != null) {
            params.set('max', String(listing.filters.max));
        }

        for (const c of listing.choices ?? []) {
            if (c.value) {
                params.set(c.key, c.value);
            }
        }

        params.set('page', String(page));

        return `${listing.path}?${params}`;
    };

    const link = 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-sf border border-current/20 px-3 text-sm font-medium hover:bg-sf-subtle';

    return (
        <nav aria-label={t('Pages')} className="mt-10 flex items-center justify-center gap-2">
            {listing.page > 1 && (
                <Link href={href(listing.page - 1)} className={link} preserveScroll={false}>
                    {t('Previous')}
                </Link>
            )}
            <span className="px-2 text-sm text-sf-muted">
                Page {listing.page} of {listing.lastPage}
            </span>
            {listing.page < listing.lastPage && (
                <Link href={href(listing.page + 1)} className={link}>
                    {t('Next')}
                </Link>
            )}
        </nav>
    );
}

function Empty({ listing }: { listing: ListingContext }) {
    const f = listing.filters;
    const filtered = !!(f?.stock || f?.min != null || f?.max != null);

    return <p className="rounded-sf-lg bg-sf-subtle px-6 py-16 text-center text-sf-muted">{listing.q || filtered ? 'No products match. Try changing or clearing the filters.' : 'There are no products here yet.'}</p>;
}

export function Grid({ props }: BlockProps<ProductListingProps>) {
    const listing = useListing();

    if (!listing) {
        return null;
    }

    return (
        <Container>
            <Header listing={listing} props={props} />
            {listing.products.length === 0 ? (
                <Empty listing={listing} />
            ) : (
                <div className="grid grid-cols-2 gap-x-3 gap-y-8 sm:gap-x-5 md:grid-cols-3 lg:grid-cols-4">
                    {listing.products.map((p) => (
                        <ProductCard key={p.id} product={p} />
                    ))}
                </div>
            )}
            <Pager listing={listing} />
        </Container>
    );
}

export function Compact({ props }: BlockProps<ProductListingProps>) {
    const listing = useListing();

    if (!listing) {
        return null;
    }

    return (
        <Container>
            <Header listing={listing} props={props} />
            {listing.products.length === 0 ? (
                <Empty listing={listing} />
            ) : (
                <div className="grid grid-cols-2 gap-x-2 gap-y-5 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
                    {listing.products.map((p) => (
                        <ProductCard key={p.id} product={p} />
                    ))}
                </div>
            )}
            <Pager listing={listing} />
        </Container>
    );
}

function Row({ p }: { p: ProductCardData }) {
    return (
        <li>
            <Link href={p.href} className="flex gap-4 py-4 hover:bg-sf-subtle/60">
                <Img image={p.image ? { url: p.image, alt: p.imageAlt } : null} ratio="aspect-square" className="w-24 shrink-0 rounded-sf sm:w-32" />
                <div className="min-w-0 flex-1">
                    <h3 className="font-medium">{p.title}</h3>
                    <p className="mt-1 text-sm">
                        <span className="font-bold">{rupees(p.price)}</span>
                        {p.compareAt && p.compareAt > p.price && <span className="ml-2 text-xs text-sf-muted line-through">{rupees(p.compareAt)}</span>}
                    </p>
                    {!p.inStock && <p className={cx('mt-1 text-xs font-semibold text-sf-muted')}>{t('Sold out')}</p>}
                </div>
            </Link>
        </li>
    );
}

export function List({ props }: BlockProps<ProductListingProps>) {
    const listing = useListing();

    if (!listing) {
        return null;
    }

    return (
        <Container className="max-w-3xl">
            <Header listing={listing} props={props} />
            {listing.products.length === 0 ? (
                <Empty listing={listing} />
            ) : (
                <ul className="divide-y divide-current/10">
                    {listing.products.map((p) => (
                        <Row key={p.id} p={p} />
                    ))}
                </ul>
            )}
            <Pager listing={listing} />
        </Container>
    );
}
