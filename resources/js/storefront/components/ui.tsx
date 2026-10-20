import { Link, router } from '@inertiajs/react';
import { Banknote, ChevronLeft, ChevronRight, Gift, Headset, ImageIcon, Plus, RotateCcw, ShieldCheck, Star, Truck } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useRef } from 'react';
import type { ReactNode } from 'react';

import { money, t } from '../locale';
import { WishlistHeart } from './wishlist';
import type { ProductCardData, SectionStyle, SfImageValue, SfLinkValue } from '../types';

export const cx = (...parts: (string | false | null | undefined)[]) => parts.filter(Boolean).join(' ');

/** Page-width container with the gutter every block shares. Width follows the theme. */
export function Container({ children, className }: { children: ReactNode; className?: string }) {
    return <div className={cx('sf-container', className)}>{children}</div>;
}

export const alignClass = (style: SectionStyle) => (style.align === 'center' ? 'text-center items-center' : 'text-left items-start');

/** Image from a resolved image value; shows a soft placeholder until the merchant picks one. */
export function Img({ image, className, ratio = 'aspect-[4/3]', priority = false, alt }: { image?: SfImageValue | null; className?: string; ratio?: string; priority?: boolean; alt?: string }) {
    if (image?.url) {
        return <img src={image.url} alt={alt ?? image.alt ?? ''} loading={priority ? 'eager' : 'lazy'} decoding="async" fetchPriority={priority ? 'high' : 'auto'} className={cx('block w-full object-cover', ratio, className)} />;
    }

    return (
        <div aria-hidden="true" className={cx('flex w-full items-center justify-center bg-gradient-to-br from-sf-subtle to-sf-brand/25 text-sf-muted', ratio, className)}>
            <ImageIcon className="size-8 opacity-40" />
        </div>
    );
}

/** Internal links navigate without a reload; external ones open safely. */
export function SfLink({ link, className, children }: { link?: SfLinkValue | null; className?: string; children: ReactNode }) {
    const href = link?.href ?? '#';

    if (href.startsWith('/')) {
        return (
            <Link href={href} className={className}>
                {children}
            </Link>
        );
    }

    const external = /^https?:\/\//.test(href);

    return (
        <a href={href} className={className} {...(external ? { target: '_blank', rel: 'noopener noreferrer' } : {})}>
            {children}
        </a>
    );
}

export function SfButton({ link, children, variant = 'primary', className }: { link?: SfLinkValue | null; children: ReactNode; variant?: 'primary' | 'secondary' | 'inverse'; className?: string }) {
    return (
        <SfLink link={link} className={cx('sf-btn', `sf-btn-${variant}`, className)}>
            {children}
        </SfLink>
    );
}

export function Heading({ level = 2, children, className }: { level?: 1 | 2 | 3; children: ReactNode; className?: string }) {
    const Tag = `h${level}` as 'h1' | 'h2' | 'h3';
    const size = { 1: 'text-[2.25rem] sm:text-5xl lg:text-[4rem]', 2: 'text-[1.75rem] sm:text-4xl lg:text-[2.75rem]', 3: 'text-lg sm:text-xl' }[level];

    return <Tag className={cx('sf-heading', size, className)}>{children}</Tag>;
}

export function Eyebrow({ children }: { children?: ReactNode }) {
    // Accent colour on light sections; on brand or dark sections the text follows the section instead.
    return children ? <p className="text-xs font-bold tracking-[0.18em] text-sf-brand-text uppercase [[data-bg=brand]_&]:text-current [[data-bg=dark]_&]:text-sf-dark-ink [[data-overlay]_&]:text-white/85">{children}</p> : null;
}

/** A section's heading row: title, optional text, and a "view all" link on the right. */
export function SectionHeader({ heading, text, link, center = false }: { heading?: string; text?: string; link?: { label: string; link: SfLinkValue } | null; center?: boolean }) {
    if (!heading && !text) {
        return null;
    }

    return (
        <div className={cx('mb-6 flex flex-wrap items-end justify-between gap-x-6 gap-y-2 sm:mb-9', center && 'justify-center text-center')}>
            <div className={cx('max-w-2xl', center && 'mx-auto')}>
                {heading && <Heading level={2}>{heading}</Heading>}
                {text && <p className="mt-2 text-base text-sf-muted">{text}</p>}
            </div>
            {link && !center && (
                <SfLink link={link.link} className="group inline-flex items-center gap-1 text-sm font-semibold underline-offset-4 hover:underline">
                    {link.label}
                    <ChevronRight className="size-4 transition-transform group-hover:translate-x-0.5" />
                </SfLink>
            )}
        </div>
    );
}

const icons: Record<string, LucideIcon> = {
    truck: Truck,
    shield: ShieldCheck,
    return: RotateCcw,
    cod: Banknote,
    support: Headset,
    star: Star,
    gift: Gift,
};

export function BadgeIcon({ name, className }: { name: string; className?: string }) {
    const Icon = icons[name] ?? Star;

    return <Icon aria-hidden="true" className={className} />;
}

/** A price in the shopper's currency: rupees unless the store offers another and they picked it (see locale.ts). */
export const rupees = (paise: number) => money(paise);

/** Open the cart drawer from anywhere (add to cart buttons, header icon). */
export const openCartDrawer = () => window.dispatchEvent(new CustomEvent('sf:cart-open'));

/**
 * The one product card every block uses. Its structure is fixed; the theme
 * decides whether it is plain, bordered, elevated or an image overlay, and
 * how tall the picture is.
 */
export function ProductCard({ product, className, showQuickAdd = true }: { product: ProductCardData; className?: string; showQuickAdd?: boolean }) {
    const canQuickAdd = showQuickAdd && product.inStock && product.variantId !== null;

    const quickAdd = (e: React.MouseEvent) => {
        e.preventDefault();
        router.post('/cart/add', { variant_id: product.variantId, quantity: 1 }, { preserveScroll: true, preserveState: true, onSuccess: openCartDrawer });
    };

    return (
        <article className={cx('sf-card group', className)}>
            <div className="sf-card-media">
                <Link href={product.href} className="sf-card-link" aria-label={product.title}>
                    {product.image ? (
                        <>
                            <img src={product.image} alt={product.imageAlt} loading="lazy" decoding="async" />
                            {product.secondImage && <img className="sf-card-alt" src={product.secondImage} alt="" loading="lazy" decoding="async" />}
                        </>
                    ) : (
                        <span aria-hidden="true" className="flex size-full items-center justify-center bg-gradient-to-br from-sf-subtle to-sf-brand/25 text-sf-muted">
                            <ImageIcon className="size-8 opacity-40" />
                        </span>
                    )}
                </Link>
                <span className="sf-card-badges pointer-events-none absolute top-2.5 left-2.5 flex flex-col items-start gap-1">
                    {product.discount && product.inStock && <span className="sf-chip bg-sf-brand text-sf-brand-contrast">-{product.discount}%</span>}
                    {product.bestseller && product.inStock && <span className="sf-chip bg-sf-ink text-sf-surface">{t('Bestseller')}</span>}
                    {product.badge && <span className={cx('sf-chip', product.badge === 'Sold out' ? 'bg-sf-dark text-sf-dark-ink' : 'bg-sf-surface text-sf-ink shadow-sm')}>{product.badge}</span>}
                </span>
                <WishlistHeart productId={product.id} title={product.title} className="absolute top-2.5 right-2.5 z-[1]" />
                {canQuickAdd && (
                    <button type="button" onClick={quickAdd} className="sf-quick-add" aria-label={`Add ${product.title} to cart`}>
                        <Plus className="size-4" aria-hidden="true" />
                        <span className="sf-quick-add-label">{t('Add to cart')}</span>
                    </button>
                )}
            </div>

            <div className="sf-card-body">
                {product.tag && <p className="sf-card-tag">{product.tag}</p>}
                <h3 className="sf-card-title">
                    <Link href={product.href}>{product.title}</Link>
                </h3>
                <p className="sf-card-price">
                    <span className="sf-card-now">{rupees(product.price)}</span>
                    {product.compareAt && product.compareAt > product.price && <span className="sf-card-was">{rupees(product.compareAt)}</span>}
                </p>
            </div>
        </article>
    );
}

/** Horizontal snap scroller with arrow buttons on larger screens. */
export function Carousel({ children, label, itemClass }: { children: ReactNode[]; label: string; itemClass: string }) {
    const track = useRef<HTMLUListElement>(null);
    const scroll = (dir: 1 | -1) => {
        const el = track.current;

        if (el) {
            el.scrollBy({ left: dir * el.clientWidth * 0.85, behavior: 'smooth' });
        }
    };

    const arrow = 'absolute top-1/3 z-10 hidden size-10 -translate-y-1/2 items-center justify-center rounded-full bg-sf-surface text-sf-ink shadow-lg ring-1 ring-black/5 transition hover:scale-105 md:flex';

    return (
        <div className="relative">
            <ul ref={track} aria-label={label} className="sf-scroller -mx-4 flex snap-x snap-mandatory scroll-px-4 gap-3 overflow-x-auto px-4 pb-2 sm:-mx-6 sm:scroll-px-6 sm:gap-5 sm:px-6 lg:mx-0 lg:scroll-px-0 lg:px-0">
                {children.map((child, i) => (
                    <li key={i} className={cx('shrink-0 snap-start', itemClass)}>
                        {child}
                    </li>
                ))}
            </ul>
            <button type="button" onClick={() => scroll(-1)} className={cx(arrow, '-left-5')} aria-label={t('Previous')}>
                <ChevronLeft className="size-5" />
            </button>
            <button type="button" onClick={() => scroll(1)} className={cx(arrow, '-right-5')} aria-label={t('Next')}>
                <ChevronRight className="size-5" />
            </button>
        </div>
    );
}

/** Star rating, shown only where a rating exists. */
export function Stars({ value, count }: { value: number; count?: number }) {
    return (
        <span className="inline-flex items-center gap-1 text-xs" aria-label={`${value} out of 5 stars`}>
            <span className="flex">
                {[1, 2, 3, 4, 5].map((i) => (
                    <Star key={i} className={cx('size-3.5', i <= Math.round(value) ? 'fill-amber-400 text-amber-400' : 'text-sf-muted/40')} />
                ))}
            </span>
            {count !== undefined && <span className="text-sf-muted">({count})</span>}
        </span>
    );
}
