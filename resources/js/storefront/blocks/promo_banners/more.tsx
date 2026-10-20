import { ArrowRight } from 'lucide-react';

import { Container, cx, Eyebrow, Heading, Img, SfLink } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { PromoBannersProps } from './index';

const list = (props: PromoBannersProps) => (props.items ?? []).filter((i) => i.heading?.trim() || i.image?.url);

/** Picture on top, words underneath, in a row of tidy cards. */
export function Cards({ props }: BlockProps<PromoBannersProps>) {
    const items = list(props).slice(0, 3);

    if (!items.length) {
        return null;
    }

    return (
        <Container>
            <div className={cx('grid gap-4 sm:gap-6', items.length === 1 ? '' : items.length === 2 ? 'md:grid-cols-2' : 'md:grid-cols-3')}>
                {items.map((it, i) => (
                    <SfLink key={i} link={it.link} className="group flex flex-col overflow-hidden rounded-sf-lg border border-current/10 bg-sf-surface text-sf-ink shadow-sm transition-shadow hover:shadow-lg">
                        <Img image={it.image} ratio="aspect-[4/3]" className="transition-transform duration-700 group-hover:scale-105" />
                        <span className="flex flex-1 flex-col p-5">
                            <Eyebrow>{it.eyebrow}</Eyebrow>
                            <span className="sf-heading mt-1 text-xl">{it.heading}</span>
                            {it.text && <span className="mt-1.5 text-sm text-sf-muted">{it.text}</span>}
                            {it.label && (
                                <span className="mt-auto inline-flex items-center gap-1.5 pt-4 text-sm font-semibold">
                                    {it.label} <ArrowRight className="size-4 transition-transform group-hover:translate-x-1" />
                                </span>
                            )}
                        </span>
                    </SfLink>
                ))}
            </div>
        </Container>
    );
}

/** Wide banners, one per row, each with its picture on alternating sides. */
export function Wide({ props }: BlockProps<PromoBannersProps>) {
    const items = list(props).slice(0, 3);

    if (!items.length) {
        return null;
    }

    return (
        <Container className="grid gap-4 sm:gap-6">
            {items.map((it, i) => (
                <SfLink key={i} link={it.link} className="group grid overflow-hidden rounded-sf-lg bg-sf-subtle text-sf-ink md:grid-cols-2">
                    <Img image={it.image} ratio={cx('aspect-[16/10] md:aspect-auto md:min-h-[18rem]', i % 2 === 1 && 'md:order-2')} className="!h-full transition-transform duration-700 group-hover:scale-105" />
                    <span className="flex flex-col justify-center p-7 sm:p-12">
                        <Eyebrow>{it.eyebrow}</Eyebrow>
                        <Heading level={2} className="mt-2 !text-2xl sm:!text-3xl">
                            {it.heading}
                        </Heading>
                        {it.text && <span className="mt-3 max-w-sm text-sf-muted">{it.text}</span>}
                        {it.label && (
                            <span className="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold">
                                <span className="border-b-2 border-current pb-0.5">{it.label}</span>
                                <ArrowRight className="size-4 transition-transform group-hover:translate-x-1" />
                            </span>
                        )}
                    </span>
                </SfLink>
            ))}
        </Container>
    );
}
