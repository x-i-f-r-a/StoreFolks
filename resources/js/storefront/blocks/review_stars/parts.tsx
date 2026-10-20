import { router } from '@inertiajs/react';
import { BadgeCheck, Check, MessageSquareReply, ThumbsUp, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';

import { Stars } from '../../components/stars';
import { cx } from '../../components/ui';
import { useOverlayLayer } from '../../renderer/ThemeProvider';

export { Stars };

export type ReviewItem = {
    id: number;
    rating: number;
    title: string | null;
    body: string | null;
    author: string;
    verified: boolean;
    date: string;
    iso: string;
    reply: string | null;
    helpful: number;
    photos: string[];
    product: { title: string; href: string } | null;
};

export type ReviewSummary = {
    avg: number;
    count: number;
    bars: Record<string, number>;
};

/** Reviews longer than this get a "Read more" so a page of them stays easy to scan. */
const LONG = 320;

/** A round badge with the reviewer's first letter: no photo of a stranger, but a face-shaped anchor for the eye. */
function Avatar({ name }: { name: string }) {
    return (
        <span aria-hidden="true" className="flex size-9 shrink-0 items-center justify-center rounded-full bg-sf-subtle text-sm font-bold text-sf-ink">
            {name.trim().charAt(0).toUpperCase() || '?'}
        </span>
    );
}

/** A photo from a review, full size, over the page. Esc or a click outside closes it. */
export function Lightbox({ photos, start, onClose }: { photos: string[]; start: number; onClose: () => void }) {
    const [i, setI] = useState(start);
    const close = useRef<HTMLButtonElement>(null);
    const layer = useOverlayLayer();

    useEffect(() => {
        close.current?.focus();
        const onKey = (e: KeyboardEvent) => {
            if (e.key === 'Escape') onClose();
            if (e.key === 'ArrowRight') setI((n) => Math.min(photos.length - 1, n + 1));
            if (e.key === 'ArrowLeft') setI((n) => Math.max(0, n - 1));
        };
        const previous = document.body.style.overflow;

        document.body.style.overflow = 'hidden';
        window.addEventListener('keydown', onKey);

        return () => {
            document.body.style.overflow = previous;
            window.removeEventListener('keydown', onKey);
        };
    }, [photos.length, onClose]);

    return createPortal(
        <div role="dialog" aria-modal="true" aria-label="Customer photo" className="fixed inset-0 z-[80] flex items-center justify-center bg-black/85 p-4" onClick={onClose}>
            <button ref={close} type="button" onClick={onClose} aria-label="Close photo" className="absolute top-4 right-4 flex size-11 cursor-pointer items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25">
                <X className="size-5" aria-hidden="true" />
            </button>
            <img src={photos[i]} alt={`Customer photo ${i + 1} of ${photos.length}`} className="max-h-[85vh] max-w-full rounded-sf object-contain" onClick={(e) => e.stopPropagation()} />
            {photos.length > 1 && (
                <p className="absolute bottom-4 text-sm text-white/80" aria-live="polite">
                    {i + 1} / {photos.length}
                </p>
            )}
        </div>,
        layer ?? document.body,
    );
}

/** One review, laid out the way shoppers expect: who, how many stars and the headline, verified, words, photos, helpful. */
export function ReviewCard({ review, showProduct = false, compact = false, marked = false }: { review: ReviewItem; showProduct?: boolean; compact?: boolean; marked?: boolean }) {
    const [open, setOpen] = useState(false);
    const [photo, setPhoto] = useState<number | null>(null);
    const long = (review.body?.length ?? 0) > LONG;

    return (
        <article className="grid gap-2 py-5 first:pt-0" aria-label={`Review by ${review.author}`}>
            <div className="flex items-center gap-2.5">
                <Avatar name={review.author} />
                <span className="text-sm font-semibold">{review.author}</span>
            </div>
            <div className="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                <Stars value={review.rating} />
                {review.title && <h3 className="font-bold">{review.title}</h3>}
            </div>
            <p className="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-sf-muted">
                <span>
                    Reviewed on <time dateTime={review.iso}>{review.date}</time>
                </span>
                {review.verified && (
                    <span className="inline-flex items-center gap-1 font-bold text-[#b45309]">
                        <BadgeCheck className="size-3.5" aria-hidden="true" /> Verified purchase
                    </span>
                )}
                {showProduct && review.product && (
                    <a href={review.product.href} className="underline underline-offset-2 hover:text-sf-ink">
                        {review.product.title}
                    </a>
                )}
            </p>
            {review.body && (
                <div>
                    <p className={cx('whitespace-pre-line text-[0.95rem] leading-relaxed', (compact || (long && !open)) && 'line-clamp-5')}>{review.body}</p>
                    {long && !compact && (
                        <button type="button" onClick={() => setOpen(!open)} aria-expanded={open} className="mt-1 cursor-pointer text-sm font-semibold text-sf-brand-text underline-offset-2 hover:underline">
                            {open ? 'Show less' : 'Read more'}
                        </button>
                    )}
                </div>
            )}
            {review.photos.length > 0 && (
                <ul className="flex flex-wrap gap-2">
                    {review.photos.map((src, i) => (
                        <li key={src}>
                            <button type="button" onClick={() => setPhoto(i)} aria-label={`Open photo ${i + 1} from ${review.author}`} className="block cursor-zoom-in overflow-hidden rounded-sf border border-current/10">
                                <img src={src} alt="" loading="lazy" className="size-20 object-cover transition-transform hover:scale-105" />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
            {photo !== null && <Lightbox photos={review.photos} start={photo} onClose={() => setPhoto(null)} />}
            {review.reply && (
                <div className="ml-2 border-l-2 border-sf-brand/50 bg-sf-subtle p-3.5 text-sm">
                    <p className="mb-1 flex items-center gap-1.5 font-semibold">
                        <MessageSquareReply className="size-4" aria-hidden="true" /> Response from the store
                    </p>
                    <p className="whitespace-pre-line text-sf-muted">{review.reply}</p>
                </div>
            )}
            {!compact && (
                <div className="flex flex-wrap items-center gap-3 pt-1">
                    <button
                        type="button"
                        disabled={marked}
                        aria-pressed={marked}
                        onClick={() => router.post(`/reviews/${review.id}/helpful`, {}, { preserveScroll: true })}
                        className={cx('inline-flex min-h-9 items-center gap-1.5 rounded-full border px-4 text-xs font-semibold transition-colors', marked ? 'border-sf-brand/40 bg-sf-subtle' : 'cursor-pointer border-current/25 hover:bg-sf-subtle')}
                    >
                        {marked ? <Check className="size-3.5" aria-hidden="true" /> : <ThumbsUp className="size-3.5" aria-hidden="true" />} {marked ? 'Marked helpful' : 'Helpful'}
                    </button>
                    {review.helpful > 0 && (
                        <span className="text-xs text-sf-muted">
                            {review.helpful} {review.helpful === 1 ? 'person' : 'people'} found this helpful
                        </span>
                    )}
                </div>
            )}
        </article>
    );
}

/** The 5-to-1 bars with percentages: how the ratings are spread. Each row can filter the reviews. */
export function Bars({ summary, active, onPick }: { summary: ReviewSummary; active?: number | null; onPick?: (stars: number | null) => void }) {
    return (
        <ul className="grid gap-1 text-sm" aria-label="Ratings by number of stars">
            {[5, 4, 3, 2, 1].map((n) => {
                const count = summary.bars[String(n)] ?? 0;
                const pct = summary.count ? Math.round((count / summary.count) * 100) : 0;
                const row = (
                    <>
                        <span className="w-12 shrink-0 text-left font-medium tabular-nums">
                            {n} star{n === 1 ? '' : 's'}
                        </span>
                        <span className="h-3 flex-1 overflow-hidden rounded-sm bg-sf-subtle ring-1 ring-current/10" aria-hidden="true">
                            <span className="block h-full bg-amber-500" style={{ width: `${pct}%` }} />
                        </span>
                        <span className="w-10 shrink-0 text-right text-sf-muted tabular-nums">{pct}%</span>
                        <span className="sr-only">{count} reviews</span>
                    </>
                );

                return (
                    <li key={n}>
                        {onPick ? (
                            <button
                                type="button"
                                aria-pressed={active === n}
                                onClick={() => onPick(active === n ? null : n)}
                                className={cx('flex min-h-9 w-full cursor-pointer items-center gap-3 rounded-sf px-1.5 hover:bg-sf-subtle', active === n && 'bg-sf-subtle font-semibold ring-1 ring-sf-brand/40')}
                            >
                                {row}
                            </button>
                        ) : (
                            <div className="flex items-center gap-3 px-1.5 py-1">{row}</div>
                        )}
                    </li>
                );
            })}
        </ul>
    );
}

/** Photos customers added, in one strip, so a shopper sees the product in real life before reading a word. */
export function PhotoStrip({ photos }: { photos: string[] }) {
    const [open, setOpen] = useState<number | null>(null);

    if (photos.length === 0) {
        return null;
    }

    return (
        <div>
            <h3 className="mb-2 text-sm font-bold">Customer photos</h3>
            <ul className="flex gap-2 overflow-x-auto pb-1">
                {photos.map((src, i) => (
                    <li key={src} className="shrink-0">
                        <button type="button" onClick={() => setOpen(i)} aria-label={`Open customer photo ${i + 1}`} className="block cursor-zoom-in overflow-hidden rounded-sf border border-current/10">
                            <img src={src} alt="" loading="lazy" className="size-20 object-cover transition-transform hover:scale-105" />
                        </button>
                    </li>
                ))}
            </ul>
            {open !== null && <Lightbox photos={photos} start={open} onClose={() => setOpen(null)} />}
        </div>
    );
}

/** The big average, its stars, the count, and a button to write one. */
export function Average({ summary, compact = false }: { summary: ReviewSummary; compact?: boolean }) {
    return (
        <div>
            <div className="flex items-end gap-3">
                <p className={cx('sf-heading leading-none tabular-nums', compact ? 'text-4xl' : 'text-5xl')}>{summary.avg.toFixed(1)}</p>
                <span className="pb-1 text-sm text-sf-muted">out of 5</span>
            </div>
            <Stars value={summary.avg} size="size-5" className="mt-2" />
            <p className="mt-1 text-sm text-sf-muted">
                {summary.count} rating{summary.count === 1 ? '' : 's'}
            </p>
        </div>
    );
}

/** Tells the review dialog (see review_form) to open. Works from any block on the page. */
export const WRITE_REVIEW_EVENT = 'sf:write-review';
export const openReviewDialog = () => window.dispatchEvent(new Event(WRITE_REVIEW_EVENT));

export function WriteButton({ className = 'sf-btn sf-btn-secondary w-full justify-center' }: { className?: string }) {
    return (
        <button type="button" onClick={openReviewDialog} className={className}>
            Write a review
        </button>
    );
}
