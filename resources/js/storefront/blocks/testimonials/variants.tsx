import { Container, cx, Heading } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { TestimonialsProps } from './index';

type Item = TestimonialsProps['items'][number];

const valid = (items: Item[] | undefined) => (items ?? []).filter((i) => i.quote?.trim());

function Quote({ item, large = false }: { item: Item; large?: boolean }) {
    return (
        <figure className="flex h-full flex-col">
            <blockquote className={cx('flex-1', large ? 'font-sf-heading text-xl leading-snug font-medium sm:text-3xl' : 'text-sm leading-relaxed sm:text-base')}>
                &ldquo;{item.quote}&rdquo;
            </blockquote>
            <figcaption className="mt-4 text-sm">
                <span className="font-semibold">{item.name}</span>
                {item.detail && <span className="text-sf-muted"> · {item.detail}</span>}
            </figcaption>
        </figure>
    );
}

function Title({ text }: { text?: string }) {
    return text ? <Heading level={2} className="mb-8 text-center">{text}</Heading> : null;
}

export function Cards({ props }: BlockProps<TestimonialsProps>) {
    const items = valid(props.items);

    if (!items.length) {
        return null;
    }

    return (
        <Container>
            <Title text={props.heading} />
            <ul className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                {items.map((item, i) => (
                    <li key={i} className="rounded-sf-lg border border-current/10 bg-sf-surface p-5 text-sf-ink shadow-sm sm:p-6">
                        <Quote item={item} />
                    </li>
                ))}
            </ul>
        </Container>
    );
}

export function Single({ props }: BlockProps<TestimonialsProps>) {
    const item = valid(props.items)[0];

    if (!item) {
        return null;
    }

    return (
        <Container className="max-w-3xl text-center">
            <Title text={props.heading} />
            <Quote item={item} large />
        </Container>
    );
}

export function Carousel({ props }: BlockProps<TestimonialsProps>) {
    const items = valid(props.items);

    if (!items.length) {
        return null;
    }

    return (
        <Container>
            <Title text={props.heading} />
            <ul className="sf-scroller -mx-4 flex snap-x snap-mandatory scroll-px-4 gap-4 overflow-x-auto px-4 sm:-mx-6 sm:scroll-px-6 sm:px-6" aria-label={props.heading || 'Reviews'}>
                {items.map((item, i) => (
                    <li key={i} className="w-[85%] shrink-0 snap-center rounded-sf-lg border border-current/10 bg-sf-surface p-5 text-sf-ink shadow-sm sm:w-[45%] lg:w-[32%]">
                        <Quote item={item} />
                    </li>
                ))}
            </ul>
        </Container>
    );
}
