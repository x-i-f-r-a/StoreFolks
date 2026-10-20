import { router } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';
import { useState } from 'react';

import { Container, cx, Eyebrow, Heading, Img, openCartDrawer, rupees, SfLink } from '../../components/ui';
import type { BlockProps, ProductCardData } from '../../types';
import type { ProductSpotlightProps } from './index';

function Price({ p }: { p: ProductCardData }) {
    return (
        <p className="flex flex-wrap items-center gap-x-3 gap-y-1">
            <span className="text-3xl font-bold tracking-tight tabular-nums">{rupees(p.price)}</span>
            {p.compareAt && p.compareAt > p.price && <span className="text-lg text-sf-muted line-through tabular-nums">{rupees(p.compareAt)}</span>}
            {p.discount && p.inStock && <span className="sf-chip bg-sf-brand text-sf-brand-contrast">Save {p.discount}%</span>}
        </p>
    );
}

/** Add to cart when the product has one variant; otherwise a link to choose options on its page. */
function Buy({ p, label, inverse = false }: { p: ProductCardData; label?: string; inverse?: boolean }) {
    const [busy, setBusy] = useState(false);
    const base = cx('sf-btn !min-h-12 w-full sm:w-auto', inverse ? 'sf-btn-inverse' : 'sf-btn-primary sf-btn-solid');

    if (!p.inStock) {
        return <span className="sf-btn sf-btn-secondary !min-h-12 cursor-not-allowed opacity-60">Sold out</span>;
    }

    if (p.variantId === null) {
        return (
            <SfLink link={{ kind: 'url', href: p.href }} className={base}>
                Choose options
            </SfLink>
        );
    }

    return (
        <button
            type="button"
            disabled={busy}
            className={base}
            onClick={() => {
                setBusy(true);
                router.post('/cart/add', { variant_id: p.variantId, quantity: 1 }, { preserveScroll: true, preserveState: true, onSuccess: openCartDrawer, onFinish: () => setBusy(false) });
            }}
        >
            {busy && <Loader2 className="size-4 animate-spin" />} {label || 'Add to cart'}
        </button>
    );
}

const pick = (data?: { products?: ProductCardData[] }) => data?.products?.[0];

export function Split({ props, data }: BlockProps<ProductSpotlightProps>) {
    const p = pick(data);

    if (!p) {
        return null;
    }

    return (
        <Container className="grid items-center gap-8 md:grid-cols-2 md:gap-14">
            <SfLink link={{ kind: 'url', href: p.href }} className="block overflow-hidden rounded-sf-lg bg-sf-subtle">
                <Img image={p.image ? { url: p.image, alt: p.imageAlt } : null} ratio="aspect-square md:aspect-[4/5]" />
            </SfLink>
            <div className="flex flex-col gap-4">
                <Eyebrow>{props.eyebrow}</Eyebrow>
                <Heading level={2}>{props.heading || p.title}</Heading>
                {(props.text || p.excerpt) && <p className="max-w-prose text-base text-sf-muted">{props.text || p.excerpt}</p>}
                <Price p={p} />
                <div className="flex flex-wrap items-center gap-3 pt-1">
                    <Buy p={p} label={props.buttonText} />
                    <SfLink link={{ kind: 'url', href: p.href }} className="text-sm font-semibold underline underline-offset-4">
                        View details
                    </SfLink>
                </div>
            </div>
        </Container>
    );
}

export function Card({ props, data }: BlockProps<ProductSpotlightProps>) {
    const p = pick(data);

    if (!p) {
        return null;
    }

    return (
        <div className="bg-sf-subtle py-2">
            <Container>
                <div className="grid overflow-hidden rounded-sf-lg bg-sf-surface text-sf-ink shadow-xl md:grid-cols-[1.1fr_1fr]">
                    <Img image={p.image ? { url: p.image, alt: p.imageAlt } : null} ratio="aspect-square md:aspect-auto md:min-h-[26rem]" className="!h-full" />
                    <div className="flex flex-col justify-center gap-4 p-7 sm:p-12">
                        <Eyebrow>{props.eyebrow}</Eyebrow>
                        <Heading level={2}>{props.heading || p.title}</Heading>
                        {(props.text || p.excerpt) && <p className="text-base text-sf-muted">{props.text || p.excerpt}</p>}
                        <Price p={p} />
                        <div>
                            <Buy p={p} label={props.buttonText} />
                        </div>
                    </div>
                </div>
            </Container>
        </div>
    );
}

export function Minimal({ props, data }: BlockProps<ProductSpotlightProps>) {
    const p = pick(data);

    if (!p) {
        return null;
    }

    return (
        <Container className="flex max-w-2xl flex-col items-center gap-4 text-center">
            <Eyebrow>{props.eyebrow}</Eyebrow>
            <Heading level={2}>{props.heading || p.title}</Heading>
            <SfLink link={{ kind: 'url', href: p.href }} className="block w-full max-w-sm overflow-hidden rounded-sf-lg bg-sf-subtle">
                <Img image={p.image ? { url: p.image, alt: p.imageAlt } : null} ratio="aspect-square" />
            </SfLink>
            {(props.text || p.excerpt) && <p className="max-w-lg text-base text-sf-muted">{props.text || p.excerpt}</p>}
            <Price p={p} />
            <Buy p={p} label={props.buttonText} />
        </Container>
    );
}
