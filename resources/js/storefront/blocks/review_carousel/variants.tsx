import { Container, cx, Eyebrow, Heading } from '../../components/ui';
import type { BlockProps, SectionData } from '../../types';
import { ReviewCard, Stars } from '../review_stars/parts';
import type { ReviewItem } from '../review_stars/parts';
import type { ReviewCarouselProps } from './index';

const read = (data?: SectionData): ReviewItem[] => (data as { reviews?: { items: ReviewItem[] } } | undefined)?.reviews?.items ?? [];

function Head({ props }: { props: ReviewCarouselProps }) {
    return props.heading || props.eyebrow ? (
        <div className="mx-auto mb-8 flex max-w-2xl flex-col items-center gap-2 text-center">
            <Eyebrow>{props.eyebrow}</Eyebrow>
            {props.heading && <Heading level={2}>{props.heading}</Heading>}
        </div>
    ) : null;
}

/** Reviews as cards in a grid. Shows nothing until the store has approved some real ones. */
export function Cards({ props, data }: BlockProps<ReviewCarouselProps>) {
    const items = read(data);

    return items.length ? (
        <Container>
            <Head props={props} />
            <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {items.map((r) => (
                    <li key={r.id} className="rounded-sf-lg bg-sf-subtle p-5">
                        <ReviewCard review={r} showProduct compact />
                    </li>
                ))}
            </ul>
        </Container>
    ) : null;
}

/** One big quote at a time in a row you can scroll sideways. */
export function Quotes({ props, data }: BlockProps<ReviewCarouselProps>) {
    const items = read(data);

    return items.length ? (
        <Container>
            <Head props={props} />
            <ul tabIndex={0} aria-label="Customer reviews" className="sf-scroller flex snap-x snap-mandatory gap-6 overflow-x-auto">
                {items.map((r) => (
                    <li key={r.id} className="w-full shrink-0 snap-center px-2 text-center sm:px-12">
                        <Stars value={r.rating} size="size-5" className="mb-4" />
                        <p className="sf-heading mx-auto max-w-3xl text-xl sm:text-3xl">&ldquo;{r.body}&rdquo;</p>
                        <p className="mt-4 text-sm text-sf-muted">
                            {r.author}
                            {r.product && <> · {r.product.title}</>}
                        </p>
                    </li>
                ))}
            </ul>
        </Container>
    ) : null;
}

/** A compact row of small review cards that scrolls sideways. */
export function Strip({ props, data }: BlockProps<ReviewCarouselProps>) {
    const items = read(data);

    return items.length ? (
        <Container>
            <Head props={props} />
            <ul tabIndex={0} aria-label="Customer reviews" className={cx('sf-scroller -mx-4 flex snap-x snap-mandatory gap-3 overflow-x-auto px-4 sm:mx-0 sm:px-0')}>
                {items.map((r) => (
                    <li key={r.id} className="w-[80%] shrink-0 snap-start rounded-sf-lg border border-current/10 p-4 sm:w-[22rem]">
                        <ReviewCard review={r} showProduct compact />
                    </li>
                ))}
            </ul>
        </Container>
    ) : null;
}
