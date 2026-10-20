import { ArrowUpRight } from 'lucide-react';

import { Carousel, Container, cx, Img, SectionHeader, SfLink } from '../../components/ui';
import type { BlockProps, SectionData } from '../../types';
import type { CollectionListProps } from './index';

type Tile = { title: string; href: string; image: string | null; count?: number };

/** Tiles come from the store's categories, or from tiles the merchant makes by hand. */
function tiles(props: CollectionListProps, data?: SectionData): Tile[] {
    if (props.source === 'custom') {
        return (props.items ?? []).filter((i) => i.label?.trim()).map((i) => ({ title: i.label, href: i.link?.href ?? '#', image: i.image?.url ?? null }));
    }

    return (data?.categories ?? []).map((c) => ({ title: c.title, href: c.href, image: c.image, count: c.count }));
}

const head = (props: CollectionListProps, center = false) => <SectionHeader heading={props.heading} text={props.subheading} link={props.cta?.label ? props.cta : null} center={center} />;

/** Round thumbnails with a label beneath, a quick way to jump to a category. */
export function Circles({ props, data }: BlockProps<CollectionListProps>) {
    const items = tiles(props, data);

    if (!items.length) {
        return null;
    }

    return (
        <Container>
            {head(props, true)}
            <ul className="sf-scroller -mx-4 flex gap-4 overflow-x-auto px-4 pb-2 sm:mx-0 sm:flex-wrap sm:justify-center sm:gap-x-8 sm:gap-y-6 sm:overflow-visible sm:px-0">
                {items.map((t, i) => (
                    <li key={i} className="w-[5.5rem] shrink-0 sm:w-36">
                        <SfLink link={{ kind: 'url', href: t.href }} className="group flex flex-col items-center gap-2.5 text-center">
                            <span className="block size-[5.5rem] overflow-hidden rounded-full bg-sf-subtle ring-2 ring-transparent transition group-hover:ring-sf-brand sm:size-36">
                                <Img image={t.image ? { url: t.image } : null} ratio="aspect-square" className="transition-transform duration-500 group-hover:scale-110" />
                            </span>
                            <span className="text-[13px] leading-tight font-semibold sm:text-sm">{t.title}</span>
                        </SfLink>
                    </li>
                ))}
            </ul>
        </Container>
    );
}

/** Square tiles with the label on the picture. */
export function Tiles({ props, style, data }: BlockProps<CollectionListProps>) {
    const items = tiles(props, data);

    if (!items.length) {
        return null;
    }

    return (
        <Container>
            {head(props, style.align === 'center')}
            <ul className={cx('grid grid-cols-2 gap-3 sm:gap-4', items.length === 3 ? 'md:grid-cols-3' : items.length === 2 ? '' : 'md:grid-cols-3 lg:grid-cols-4')}>
                {items.map((t, i) => (
                    <li key={i}>
                        <SfLink link={{ kind: 'url', href: t.href }} className="group relative block overflow-hidden rounded-sf-lg bg-sf-subtle" data-overlay>
                            <Img image={t.image ? { url: t.image } : null} ratio="aspect-square" className="transition-transform duration-700 group-hover:scale-105" />
                            <span aria-hidden="true" className="absolute inset-0 bg-gradient-to-t from-black/65 via-black/5 to-transparent" />
                            <span className="absolute inset-x-0 bottom-0 flex items-end justify-between p-3.5 text-white sm:p-4">
                                <span>
                                    <span className="block text-sm leading-tight font-bold sm:text-base">{t.title}</span>
                                    {t.count !== undefined && (
                                        <span className="mt-0.5 block text-xs text-white/80">
                                            {t.count} {t.count === 1 ? 'item' : 'items'}
                                        </span>
                                    )}
                                </span>
                                <ArrowUpRight className="size-5 shrink-0 opacity-0 transition group-hover:opacity-100" />
                            </span>
                        </SfLink>
                    </li>
                ))}
            </ul>
        </Container>
    );
}

/** Tall cards in a row you can swipe, with a "shop now" call to action. */
export function Cards({ props, data }: BlockProps<CollectionListProps>) {
    const items = tiles(props, data);

    if (!items.length) {
        return null;
    }

    return (
        <Container>
            {head(props)}
            <Carousel label={props.heading || 'Categories'} itemClass="w-[62%] sm:w-[36%] lg:w-[calc(25%-0.95rem)]">
                {items.map((t, i) => (
                    <SfLink key={i} link={{ kind: 'url', href: t.href }} className="group block">
                        <span className="relative block overflow-hidden rounded-sf-lg bg-sf-subtle">
                            <Img image={t.image ? { url: t.image } : null} ratio="aspect-[3/4]" className="transition-transform duration-700 group-hover:scale-105" />
                        </span>
                        <span className="mt-3 flex items-center justify-between gap-2">
                            <span className="text-[15px] font-semibold">{t.title}</span>
                            <span className={cx('flex size-8 items-center justify-center rounded-full bg-sf-ink text-sf-surface transition group-hover:bg-sf-brand group-hover:text-sf-brand-contrast')}>
                                <ArrowUpRight className="size-4" />
                            </span>
                        </span>
                    </SfLink>
                ))}
            </Carousel>
        </Container>
    );
}
