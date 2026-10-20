import { ArrowRight, ArrowUpRight } from 'lucide-react';

import { Container, cx, Img, SectionHeader, SfLink } from '../../components/ui';
import type { BlockProps, SectionData } from '../../types';
import type { CollectionListProps } from './index';

type Tile = { title: string; href: string; image: string | null; count?: number };

function tiles(props: CollectionListProps, data?: SectionData): Tile[] {
    if (props.source === 'custom') {
        return (props.items ?? []).filter((i) => i.label?.trim()).map((i) => ({ title: i.label, href: i.link?.href ?? '#', image: i.image?.url ?? null }));
    }

    return (data?.categories ?? []).map((c) => ({ title: c.title, href: c.href, image: c.image, count: c.count }));
}

const head = (props: CollectionListProps, center = false) => <SectionHeader heading={props.heading} text={props.subheading} link={props.cta?.label ? props.cta : null} center={center} />;

function Photo({ t, className, ratio }: { t: Tile; className?: string; ratio: string }) {
    return (
        <SfLink link={{ kind: 'url', href: t.href }} data-overlay className={cx('group relative block overflow-hidden rounded-sf-lg bg-sf-subtle', className)}>
            <Img image={t.image ? { url: t.image } : null} ratio={ratio} className="!h-full transition-transform duration-700 group-hover:scale-105" />
            <span aria-hidden="true" className="absolute inset-0 bg-linear-to-t from-black/70 via-black/10 to-transparent" />
            <span className="absolute inset-x-0 bottom-0 flex items-end justify-between p-4 text-white sm:p-5">
                <span>
                    <span className="sf-heading block text-lg sm:text-2xl">{t.title}</span>
                    {t.count !== undefined && (
                        <span className="mt-0.5 block text-xs text-white/80">
                            {t.count} {t.count === 1 ? 'item' : 'items'}
                        </span>
                    )}
                </span>
                <span className="flex size-9 items-center justify-center rounded-full bg-white/20 backdrop-blur transition group-hover:bg-white group-hover:text-black">
                    <ArrowUpRight className="size-4" />
                </span>
            </span>
        </SfLink>
    );
}

/** One big tile next to a stack of smaller ones. */
export function Showcase({ props, style, data }: BlockProps<CollectionListProps>) {
    const items = tiles(props, data).slice(0, 5);

    if (!items.length) {
        return null;
    }

    const [first, ...rest] = items;

    return (
        <Container>
            {head(props, style.align === 'center')}
            <div className="grid gap-3 sm:gap-5 md:grid-cols-2">
                <Photo t={first} ratio="aspect-[4/5] md:aspect-auto md:h-full md:min-h-[32rem]" />
                {rest.length > 0 && (
                    <div className={cx('grid gap-3 sm:gap-5', rest.length > 1 ? 'grid-cols-2' : '')}>
                        {rest.map((t, i) => (
                            <Photo key={i} t={t} ratio="aspect-square" className={rest.length === 3 && i === 0 ? 'col-span-2' : ''} />
                        ))}
                    </div>
                )}
            </div>
        </Container>
    );
}

/** A clean text list with arrows, for stores with many categories. */
export function Links({ props, style, data }: BlockProps<CollectionListProps>) {
    const items = tiles(props, data);

    if (!items.length) {
        return null;
    }

    return (
        <Container>
            {head(props, style.align === 'center')}
            <ul className="grid gap-x-10 border-t border-current/10 sm:grid-cols-2 lg:grid-cols-3">
                {items.map((t, i) => (
                    <li key={i} className="border-b border-current/10">
                        <SfLink link={{ kind: 'url', href: t.href }} className="group flex items-center justify-between gap-4 py-4 sm:py-5">
                            <span className="flex items-center gap-4">
                                {t.image && (
                                    <span className="block size-12 shrink-0 overflow-hidden rounded-full bg-sf-subtle">
                                        <Img image={{ url: t.image }} ratio="aspect-square" />
                                    </span>
                                )}
                                <span>
                                    <span className="sf-heading block text-lg">{t.title}</span>
                                    {t.count !== undefined && (
                                        <span className="block text-xs text-sf-muted">
                                            {t.count} {t.count === 1 ? 'item' : 'items'}
                                        </span>
                                    )}
                                </span>
                            </span>
                            <ArrowRight className="size-5 text-sf-muted transition group-hover:translate-x-1 group-hover:text-sf-ink" />
                        </SfLink>
                    </li>
                ))}
            </ul>
        </Container>
    );
}
