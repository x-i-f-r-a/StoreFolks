import { router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';

import { Container, cx, Heading } from '../../components/ui';
import type { BlockProps, SectionData } from '../../types';
import { Average, Bars, openReviewDialog, PhotoStrip, ReviewCard, WriteButton } from '../review_stars/parts';
import type { ReviewItem, ReviewSummary } from '../review_stars/parts';
import type { ReviewListProps } from './index';

type ListData = {
    summary: ReviewSummary;
    items: ReviewItem[];
    page: number;
    lastPage: number;
    sort: string;
    stars: number | null;
    photos: boolean;
    verified: boolean;
    gallery: string[];
    marked: number[];
};

const read = (data?: SectionData): ListData | null => (data as { reviews?: ListData } | undefined)?.reviews ?? null;

/** Change a filter or the page by reloading this page with a new query, keeping the scroll position. */
function go(change: Record<string, string | null>) {
    const query = new URLSearchParams(window.location.search);

    Object.entries(change).forEach(([k, v]) => (v === null ? query.delete(k) : query.set(k, v)));

    if (!('reviews_page' in change)) {
        query.delete('reviews_page');
    }

    router.get(window.location.pathname, Object.fromEntries(query), { preserveScroll: true, preserveState: true, replace: true });
}

const filtered = (d: ListData) => d.stars !== null || d.photos || d.verified;

function Chip({ on, onClick, children }: { on: boolean; onClick: () => void; children: React.ReactNode }) {
    return (
        <button type="button" aria-pressed={on} onClick={onClick} className={cx('min-h-9 cursor-pointer rounded-full border px-3.5 text-sm font-semibold transition-colors', on ? 'border-sf-ink bg-sf-ink text-sf-surface' : 'border-current/25 hover:bg-sf-subtle')}>
            {children}
        </button>
    );
}

/** Filter chips and sort, in one row that wraps on a phone. */
function Controls({ d }: { d: ListData }) {
    return (
        <div className="mb-2 flex flex-wrap items-center gap-2">
            <Chip on={!filtered(d)} onClick={() => go({ reviews_stars: null, reviews_photos: null, reviews_verified: null })}>
                All
            </Chip>
            <Chip on={d.photos} onClick={() => go({ reviews_photos: d.photos ? null : '1' })}>
                With photos
            </Chip>
            <Chip on={d.verified} onClick={() => go({ reviews_verified: d.verified ? null : '1' })}>
                Verified purchase
            </Chip>
            {d.stars && (
                <Chip on onClick={() => go({ reviews_stars: null })}>
                    {d.stars} star{d.stars === 1 ? '' : 's'} ×
                </Chip>
            )}
            <label className="ml-auto flex items-center gap-2 text-sm">
                <span className="text-sf-muted">Sort by</span>
                <select value={d.sort} onChange={(e) => go({ reviews_sort: e.target.value === 'newest' ? null : e.target.value })} className="h-10 rounded-sf border border-current/25 bg-sf-surface px-2 font-medium">
                    <option value="newest">Most recent</option>
                    <option value="helpful">Most helpful</option>
                    <option value="highest">Highest rated</option>
                    <option value="lowest">Lowest rated</option>
                </select>
            </label>
        </div>
    );
}

/** 1 2 3 … 9, with the current page marked: easier to jump around than Previous and Next alone. */
function Pager({ d }: { d: ListData }) {
    if (d.lastPage <= 1) {
        return null;
    }

    const pages = Array.from({ length: d.lastPage }, (_, i) => i + 1).filter((n) => n === 1 || n === d.lastPage || Math.abs(n - d.page) <= 1);
    const step = 'flex size-10 items-center justify-center rounded-full text-sm font-semibold';

    return (
        <nav aria-label="Review pages" className="mt-6 flex flex-wrap items-center justify-center gap-1">
            <button type="button" disabled={d.page <= 1} onClick={() => go({ reviews_page: String(d.page - 1) })} aria-label="Previous page" className={cx(step, 'cursor-pointer hover:bg-sf-subtle disabled:cursor-default disabled:opacity-30')}>
                <ChevronLeft className="size-5" aria-hidden="true" />
            </button>
            {pages.map((n, i) => (
                <span key={n} className="flex items-center gap-1">
                    {i > 0 && n - pages[i - 1] > 1 && <span aria-hidden="true" className="px-1 text-sf-muted">…</span>}
                    <button type="button" aria-current={n === d.page ? 'page' : undefined} aria-label={`Page ${n}`} onClick={() => go({ reviews_page: String(n) })} className={cx(step, 'cursor-pointer', n === d.page ? 'bg-sf-ink text-sf-surface' : 'hover:bg-sf-subtle')}>
                        {n}
                    </button>
                </span>
            ))}
            <button type="button" disabled={d.page >= d.lastPage} onClick={() => go({ reviews_page: String(d.page + 1) })} aria-label="Next page" className={cx(step, 'cursor-pointer hover:bg-sf-subtle disabled:cursor-default disabled:opacity-30')}>
                <ChevronRight className="size-5" aria-hidden="true" />
            </button>
        </nav>
    );
}

function Empty({ d }: { d: ListData }) {
    return (
        <div className="rounded-sf-lg bg-sf-subtle p-8 text-center">
            <p className="font-semibold">{filtered(d) ? 'No reviews match those filters.' : d.summary.count === 0 ? 'No reviews yet.' : 'No reviews on this page.'}</p>
            <p className="mt-1 text-sm text-sf-muted">{filtered(d) ? 'Try removing a filter.' : 'Be the first to share what you think.'}</p>
            {filtered(d) ? (
                <button type="button" onClick={() => go({ reviews_stars: null, reviews_photos: null, reviews_verified: null })} className="sf-btn sf-btn-secondary mt-4">
                    Clear filters
                </button>
            ) : (
                <button type="button" onClick={openReviewDialog} className="sf-btn sf-btn-primary sf-btn-solid mt-4">
                    Write a review
                </button>
            )}
        </div>
    );
}

function Shell({ props, children }: { props: ReviewListProps; children: React.ReactNode }) {
    return (
        <Container>
            <section id="reviews" aria-labelledby="reviews-heading" className="scroll-mt-24">
                {props.heading && (
                    <Heading level={2} className="mb-6">
                        <span id="reviews-heading">{props.heading}</span>
                    </Heading>
                )}
                {children}
            </section>
        </Container>
    );
}

function Reviews({ d, cards }: { d: ListData; cards?: boolean }) {
    return (
        <>
            {d.items.length === 0 ? (
                <Empty d={d} />
            ) : (
                <ul className={cards ? 'grid gap-4 md:grid-cols-2' : 'divide-y divide-current/10'}>
                    {d.items.map((r) => (
                        <li key={r.id} className={cx(cards && 'rounded-sf-lg border border-current/10 p-5')}>
                            <ReviewCard review={r} marked={d.marked.includes(r.id)} />
                        </li>
                    ))}
                </ul>
            )}
            <Pager d={d} />
        </>
    );
}

/** Amazon style: the rating summary in a sticky column, photos and filters above the reviews. */
export function SummaryFirst({ props, data }: BlockProps<ReviewListProps>) {
    const d = read(data);

    if (!d) {
        return null;
    }

    return (
        <Shell props={props}>
            <div className={cx('grid gap-8', d.summary.count > 0 && 'lg:grid-cols-[19rem_1fr] lg:gap-14')}>
                {d.summary.count > 0 && (
                    <aside className="grid gap-5 lg:sticky lg:top-24 lg:self-start">
                        <Average summary={d.summary} />
                        <Bars summary={d.summary} active={d.stars} onPick={(n) => go({ reviews_stars: n === null ? null : String(n) })} />
                        <div className="border-t border-current/10 pt-5">
                            <p className="mb-2 text-sm font-bold">Review this product</p>
                            <p className="mb-3 text-sm text-sf-muted">Share your thoughts with other customers.</p>
                            <WriteButton />
                        </div>
                    </aside>
                )}
                <div>
                    {d.summary.count > 0 && (
                        <div className="mb-5 grid gap-5">
                            <PhotoStrip photos={d.gallery} />
                            <Controls d={d} />
                        </div>
                    )}
                    <Reviews d={d} />
                </div>
            </div>
        </Shell>
    );
}

/** Flipkart style: a big rating badge and the bars side by side on top, then the reviews underneath. */
export function List({ props, data }: BlockProps<ReviewListProps>) {
    const d = read(data);

    if (!d) {
        return null;
    }

    return (
        <Shell props={props}>
            {d.summary.count > 0 && (
                <div className="mb-6 grid gap-6 rounded-sf-lg border border-current/10 p-5 sm:grid-cols-[auto_1fr_auto] sm:items-center sm:gap-10">
                    <Average summary={d.summary} compact />
                    <Bars summary={d.summary} active={d.stars} onPick={(n) => go({ reviews_stars: n === null ? null : String(n) })} />
                    <div className="sm:w-48">
                        <WriteButton />
                    </div>
                </div>
            )}
            {d.summary.count > 0 && (
                <div className="mb-5 grid gap-5">
                    <PhotoStrip photos={d.gallery} />
                    <Controls d={d} />
                </div>
            )}
            <Reviews d={d} />
        </Shell>
    );
}

/** Reviews as cards, two across on wide screens. */
export function Grid({ props, data }: BlockProps<ReviewListProps>) {
    const d = read(data);

    if (!d) {
        return null;
    }

    return (
        <Shell props={props}>
            {d.summary.count > 0 && (
                <div className="mb-6 flex flex-wrap items-center gap-x-8 gap-y-4">
                    <Average summary={d.summary} compact />
                    <div className="min-w-[16rem] flex-1">
                        <Bars summary={d.summary} active={d.stars} onPick={(n) => go({ reviews_stars: n === null ? null : String(n) })} />
                    </div>
                    <WriteButton />
                </div>
            )}
            {d.summary.count > 0 && (
                <div className="mb-5">
                    <Controls d={d} />
                </div>
            )}
            <Reviews d={d} cards />
        </Shell>
    );
}
