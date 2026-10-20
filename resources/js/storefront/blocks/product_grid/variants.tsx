import { useState } from 'react';

import { Carousel as Scroller, Container, cx, ProductCard, SectionHeader } from '../../components/ui';
import type { BlockProps, ProductCardData } from '../../types';
import type { ProductGridProps } from './index';

const head = (props: ProductGridProps, center: boolean) => (
    <SectionHeader heading={props.heading} text={props.subheading} link={props.cta?.label ? props.cta : null} center={center} />
);

// A section with nothing to show stays out of the way on the live store.

export function Grid({ props, style, data }: BlockProps<ProductGridProps>) {
    const products = data?.products ?? [];

    if (products.length === 0) {
        return null;
    }

    return (
        <Container>
            {head(props, style.align === 'center')}
            <div className="grid grid-cols-2 gap-x-3 gap-y-8 sm:gap-x-5 sm:gap-y-10 md:grid-cols-3 lg:grid-cols-4">
                {products.map((p) => (
                    <ProductCard key={p.id} product={p} />
                ))}
            </div>
        </Container>
    );
}

export function Carousel({ props, style, data }: BlockProps<ProductGridProps>) {
    const products = data?.products ?? [];

    if (products.length === 0) {
        return null;
    }

    return (
        <Container>
            {head(props, style.align === 'center')}
            <Scroller label={props.heading || 'Products'} itemClass="w-[46%] sm:w-[31%] lg:w-[calc(25%-0.95rem)]">
                {products.map((p) => (
                    <ProductCard key={p.id} product={p} />
                ))}
            </Scroller>
        </Container>
    );
}

export function Featured({ props, style, data }: BlockProps<ProductGridProps>) {
    const [first, ...rest] = data?.products ?? [];

    if (!first) {
        return null;
    }

    return (
        <Container>
            {head(props, style.align === 'center')}
            <div className="grid gap-x-5 gap-y-8 md:grid-cols-2">
                <ProductCard product={first} />
                <div className="grid grid-cols-2 content-start gap-x-3 gap-y-8 sm:gap-x-5">
                    {rest.slice(0, 4).map((p) => (
                        <ProductCard key={p.id} product={p} />
                    ))}
                </div>
            </div>
        </Container>
    );
}

/** Pill tabs, one per category, each with its own products. */
export function Tabs({ props, style, data }: BlockProps<ProductGridProps>) {
    const tabs = (data?.tabs ?? []).filter((t) => t.products.length > 0);
    const [active, setActive] = useState(0);

    if (tabs.length === 0) {
        return null;
    }

    const current: { label: string; products: ProductCardData[] } = tabs[Math.min(active, tabs.length - 1)];

    return (
        <Container>
            {head(props, style.align === 'center')}
            <div role="tablist" aria-label={props.heading || 'Categories'} className="sf-scroller -mx-4 mb-6 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:mb-8 sm:px-0">
                {tabs.map((t, i) => (
                    <button
                        key={t.label}
                        type="button"
                        role="tab"
                        aria-selected={i === active}
                        onClick={() => setActive(i)}
                        className={cx(
                            'shrink-0 rounded-full border-2 px-5 py-2 text-sm font-semibold transition-colors',
                            i === active ? 'border-sf-ink bg-sf-ink text-sf-surface' : 'border-current/15 hover:border-current/40',
                        )}
                    >
                        {t.label}
                    </button>
                ))}
            </div>
            <div role="tabpanel" className="grid animate-sf-fade grid-cols-2 gap-x-3 gap-y-8 sm:gap-x-5 sm:gap-y-10 md:grid-cols-3 lg:grid-cols-4" key={current.label}>
                {current.products.slice(0, 8).map((p) => (
                    <ProductCard key={p.id} product={p} />
                ))}
            </div>
        </Container>
    );
}
