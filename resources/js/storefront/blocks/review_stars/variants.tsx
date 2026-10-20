import { Star } from 'lucide-react';

import { Container } from '../../components/ui';
import { useStorefront } from '../../renderer/StorefrontContext';
import type { BlockProps, ProductContext, SectionData } from '../../types';
import type { ReviewStarsProps } from './index';
import { Bars, Stars } from './parts';
import type { ReviewSummary } from './parts';

const summaryOf = (data?: SectionData, product?: ProductContext): ReviewSummary | null => {
    const s = (data as { reviews?: { summary?: ReviewSummary } } | undefined)?.reviews?.summary ?? (product?.rating ? { avg: product.rating.avg, count: product.rating.count, bars: {} } : null);

    return s && s.count > 0 ? s : null;
};

function Empty({ text }: { text?: string }) {
    return text ? (
        <Container>
            <p className="text-sm text-sf-muted">{text}</p>
        </Container>
    ) : null;
}

const jump = (e: React.MouseEvent) => {
    const target = document.getElementById('reviews');

    if (target) {
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth' });
    }
};

/** Stars with "4.6 (128 reviews)" beside them. */
export function Inline({ props, data }: BlockProps<ReviewStarsProps>) {
    const { context } = useStorefront();
    const s = summaryOf(data, context.product);

    return s ? (
        <Container>
            <a href="#reviews" onClick={jump} className="inline-flex items-center gap-2 text-sm hover:underline">
                <Stars value={s.avg} />
                <span className="font-semibold tabular-nums">{s.avg.toFixed(1)}</span>
                <span className="text-sf-muted">
                    ({s.count} review{s.count === 1 ? '' : 's'})
                </span>
            </a>
        </Container>
    ) : (
        <Empty text={props.emptyText} />
    );
}

/** A small rounded pill: one star, the number and the count. */
export function Badge({ props, data }: BlockProps<ReviewStarsProps>) {
    const { context } = useStorefront();
    const s = summaryOf(data, context.product);

    return s ? (
        <Container>
            <a href="#reviews" onClick={jump} className="inline-flex items-center gap-1.5 rounded-full bg-sf-subtle px-3 py-1.5 text-sm font-semibold hover:opacity-80">
                <Star className="size-4 fill-current text-amber-500" aria-hidden="true" />
                <span className="tabular-nums">{s.avg.toFixed(1)}</span>
                <span className="font-normal text-sf-muted">· {s.count} review{s.count === 1 ? '' : 's'}</span>
            </a>
        </Container>
    ) : (
        <Empty text={props.emptyText} />
    );
}

/** A big average with the spread of ratings next to it. */
export function Detailed({ props, data }: BlockProps<ReviewStarsProps>) {
    const { context } = useStorefront();
    const s = summaryOf(data, context.product);

    return s ? (
        <Container>
            <div className="grid max-w-xl items-center gap-6 sm:grid-cols-[auto_1fr]">
                <div className="text-center sm:text-left">
                    <p className="sf-heading text-5xl tabular-nums">{s.avg.toFixed(1)}</p>
                    <Stars value={s.avg} size="size-5" className="mt-1" />
                    <p className="mt-1 text-sm text-sf-muted">
                        {s.count} review{s.count === 1 ? '' : 's'}
                    </p>
                </div>
                {Object.keys(s.bars).length > 0 && <Bars summary={s} />}
            </div>
        </Container>
    ) : (
        <Empty text={props.emptyText} />
    );
}
