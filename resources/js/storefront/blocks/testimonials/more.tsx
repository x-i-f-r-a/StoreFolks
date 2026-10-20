import { Quote as QuoteIcon } from 'lucide-react';

import { Container, cx, Heading, Stars } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { TestimonialsProps } from './index';

type Item = TestimonialsProps['items'][number];

const valid = (items: Item[] | undefined) => (items ?? []).filter((i) => i.quote?.trim());

function Title({ text, left = false }: { text?: string; left?: boolean }) {
    return text ? (
        <Heading level={2} className={cx('mb-8', !left && 'text-center')}>
            {text}
        </Heading>
    ) : null;
}

function Who({ item }: { item: Item }) {
    return (
        <figcaption className="mt-4 flex items-center gap-3 text-sm">
            <span aria-hidden="true" className="flex size-9 shrink-0 items-center justify-center rounded-full bg-sf-ink text-sm font-bold text-sf-surface">
                {item.name?.trim().slice(0, 1).toUpperCase() || '?'}
            </span>
            <span>
                <span className="block font-semibold">{item.name}</span>
                {item.detail && <span className="block text-xs text-sf-muted">{item.detail}</span>}
            </span>
        </figcaption>
    );
}

/** Cards with star ratings, laid out in a tidy grid. */
export function Stars5({ props }: BlockProps<TestimonialsProps>) {
    const items = valid(props.items);

    if (!items.length) {
        return null;
    }

    return (
        <Container>
            <Title text={props.heading} />
            <ul className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                {items.map((item, i) => (
                    <li key={i} className="flex flex-col rounded-sf-lg border border-current/10 bg-sf-surface p-6 text-sf-ink shadow-sm">
                        <Stars value={item.rating ?? 5} />
                        <figure className="mt-3 flex flex-1 flex-col">
                            <blockquote className="flex-1 text-[15px] leading-relaxed">{item.quote}</blockquote>
                            <Who item={item} />
                        </figure>
                    </li>
                ))}
            </ul>
        </Container>
    );
}

/** Quotes of different lengths packed in columns, like a wall of notes. */
export function Wall({ props }: BlockProps<TestimonialsProps>) {
    const items = valid(props.items);

    if (!items.length) {
        return null;
    }

    return (
        <Container>
            <Title text={props.heading} />
            <ul className="columns-1 gap-4 sm:columns-2 lg:columns-3 [&>li]:mb-4">
                {items.map((item, i) => (
                    <li key={i} className={cx('break-inside-avoid rounded-sf-lg p-6', i % 4 === 0 ? 'bg-sf-subtle text-sf-ink' : 'border border-current/10 bg-sf-surface text-sf-ink shadow-sm')}>
                        <QuoteIcon aria-hidden="true" className="mb-3 size-6 text-sf-brand-text" />
                        <figure>
                            <blockquote className="text-[15px] leading-relaxed">{item.quote}</blockquote>
                            {item.rating ? <div className="mt-3"><Stars value={item.rating} /></div> : null}
                            <Who item={item} />
                        </figure>
                    </li>
                ))}
            </ul>
        </Container>
    );
}

/** A big heading and rating summary on the left, reviews stacked on the right. */
export function Summary({ props }: BlockProps<TestimonialsProps>) {
    const items = valid(props.items);

    if (!items.length) {
        return null;
    }

    const rated = items.filter((i) => i.rating);
    const average = rated.length ? rated.reduce((s, i) => s + (i.rating ?? 0), 0) / rated.length : 5;

    return (
        <Container className="grid gap-8 md:grid-cols-[1fr_1.6fr] md:gap-14">
            <div className="md:sticky md:top-24 md:self-start">
                <Title text={props.heading} left />
                <p className="flex items-baseline gap-3">
                    <span className="sf-heading text-6xl">{average.toFixed(1)}</span>
                    <span className="text-sm text-sf-muted">out of 5</span>
                </p>
                <div className="mt-2">
                    <Stars value={average} count={items.length} />
                </div>
            </div>
            <ul className="divide-y divide-current/10 border-y border-current/10">
                {items.map((item, i) => (
                    <li key={i} className="py-6">
                        <Stars value={item.rating ?? 5} />
                        <figure className="mt-2">
                            <blockquote className="text-[15px] leading-relaxed">{item.quote}</blockquote>
                            <Who item={item} />
                        </figure>
                    </li>
                ))}
            </ul>
        </Container>
    );
}
