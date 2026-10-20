import { Container, cx, ProductCard, SectionHeader, SfLink } from '../../components/ui';
import { Img, rupees } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { ProductGridProps } from './index';

const head = (props: ProductGridProps, center: boolean) => <SectionHeader heading={props.heading} text={props.subheading} link={props.cta?.label ? props.cta : null} center={center} />;

/** The first product is large; the rest tile around it, like a magazine page. */
export function Bento({ props, style, data }: BlockProps<ProductGridProps>) {
    // 5 or 9 products fill the 4-column grid exactly (one large tile takes four cells).
    const all = data?.products ?? [];
    const products = all.slice(0, all.length >= 9 ? 9 : all.length >= 5 ? 5 : all.length);

    if (products.length === 0) {
        return null;
    }

    return (
        <Container>
            {head(props, style.align === 'center')}
            <div className="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
                {products.map((p, i) => (
                    <div key={p.id} className={cx(i === 0 && products.length > 2 && 'col-span-2 row-span-2')}>
                        <ProductCard product={p} />
                    </div>
                ))}
            </div>
        </Container>
    );
}

/** Small horizontal rows: picture on the left, name and price on the right. Dense and quick to scan. */
export function Compact({ props, style, data }: BlockProps<ProductGridProps>) {
    const products = data?.products ?? [];

    if (products.length === 0) {
        return null;
    }

    return (
        <Container>
            {head(props, style.align === 'center')}
            <ul className="grid gap-x-8 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                {products.map((p) => (
                    <li key={p.id}>
                        <SfLink link={{ kind: 'url', href: p.href }} className="group flex items-center gap-4 rounded-sf-lg border border-current/10 bg-sf-surface p-3 text-sf-ink transition-shadow hover:shadow-md">
                            <span className="block w-20 shrink-0 overflow-hidden rounded-sf sm:w-24">
                                <Img image={p.image ? { url: p.image, alt: p.imageAlt } : null} ratio="aspect-square" className="transition-transform duration-500 group-hover:scale-105" />
                            </span>
                            <span className="min-w-0 flex-1">
                                {p.tag && <span className="block text-[11px] font-semibold tracking-wider text-sf-muted uppercase">{p.tag}</span>}
                                <span className="line-clamp-2 text-sm font-medium sm:text-[15px]">{p.title}</span>
                                <span className="mt-1 flex flex-wrap items-baseline gap-x-2 text-sm">
                                    <span className="font-bold tabular-nums">{rupees(p.price)}</span>
                                    {p.compareAt && p.compareAt > p.price && <span className="text-xs text-sf-muted line-through tabular-nums">{rupees(p.compareAt)}</span>}
                                </span>
                            </span>
                            {p.discount && p.inStock && <span className="sf-chip shrink-0 bg-sf-brand text-sf-brand-contrast">-{p.discount}%</span>}
                        </SfLink>
                    </li>
                ))}
            </ul>
        </Container>
    );
}

/** Three big products across, with a lot of white space around them. For small, curated catalogues. */
export function Showcase({ props, style, data }: BlockProps<ProductGridProps>) {
    const products = (data?.products ?? []).slice(0, 3);

    if (products.length === 0) {
        return null;
    }

    return (
        <Container>
            {head(props, true)}
            <div className={cx('mx-auto grid gap-6 sm:gap-10', products.length === 1 ? 'max-w-sm' : products.length === 2 ? 'max-w-3xl sm:grid-cols-2' : 'sm:grid-cols-3', style.align === 'center' && 'text-center')}>
                {products.map((p) => (
                    <ProductCard key={p.id} product={p} />
                ))}
            </div>
        </Container>
    );
}
