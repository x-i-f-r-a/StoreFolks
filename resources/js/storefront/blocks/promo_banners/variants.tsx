import { ArrowRight } from 'lucide-react';

import { Container, cx, Eyebrow, Img, SfLink } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { PromoBannersProps } from './index';

type Item = PromoBannersProps['items'][number];

function Banner({ item, className, tall = false, big = false }: { item: Item; className?: string; tall?: boolean; big?: boolean }) {
    return (
        <SfLink link={item.link} className={cx('group relative isolate flex overflow-hidden rounded-sf-lg bg-sf-dark text-white', className)}>
            <Img image={item.image} ratio="absolute inset-0 -z-10 h-full" className="!h-full transition-transform duration-700 group-hover:scale-105" />
            <span aria-hidden="true" className="absolute inset-0 -z-10 bg-gradient-to-t from-black/70 via-black/20 to-black/5" />
            <span className={cx('flex w-full flex-col justify-end p-5 sm:p-7', tall ? 'min-h-[22rem] sm:min-h-[28rem]' : 'min-h-[13rem] sm:min-h-[17rem]', big && 'lg:min-h-[34rem]')}>
                <span data-overlay><Eyebrow>{item.eyebrow}</Eyebrow></span>
                <span className={cx('sf-heading mt-1.5', big ? 'text-3xl sm:text-4xl' : 'text-2xl sm:text-3xl')}>{item.heading}</span>
                {item.text && <span className="mt-1.5 max-w-xs text-sm text-white/85">{item.text}</span>}
                {item.label && (
                    <span className="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold">
                        <span className="border-b-2 border-white pb-0.5">{item.label}</span>
                        <ArrowRight className="size-4 transition-transform group-hover:translate-x-1" />
                    </span>
                )}
            </span>
        </SfLink>
    );
}

const list = (props: PromoBannersProps) => (props.items ?? []).filter((i) => i.heading?.trim() || i.image?.url);

export function TwoUp({ props }: BlockProps<PromoBannersProps>) {
    const items = list(props).slice(0, 2);

    return items.length ? (
        <Container>
            <div className="grid gap-3 sm:gap-5 md:grid-cols-2">
                {items.map((it, i) => (
                    <Banner key={i} item={it} tall />
                ))}
            </div>
        </Container>
    ) : null;
}

export function ThreeUp({ props }: BlockProps<PromoBannersProps>) {
    const items = list(props).slice(0, 3);

    return items.length ? (
        <Container>
            <div className="grid gap-3 sm:gap-5 md:grid-cols-3">
                {items.map((it, i) => (
                    <Banner key={i} item={it} tall />
                ))}
            </div>
        </Container>
    ) : null;
}

export function Mosaic({ props }: BlockProps<PromoBannersProps>) {
    const [first, ...rest] = list(props).slice(0, 3);

    return first ? (
        <Container>
            <div className="grid gap-3 sm:gap-5 lg:grid-cols-[1.4fr_1fr]">
                <Banner item={first} className="lg:row-span-2" tall big />
                {rest.map((it, i) => (
                    <Banner key={i} item={it} />
                ))}
            </div>
        </Container>
    ) : null;
}
