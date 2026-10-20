import { useForm, usePage } from '@inertiajs/react';
import { CheckCircle2, ImagePlus, Loader2, Star, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';

import { TextField } from '../../components/commerce';
import { Container, cx, Heading } from '../../components/ui';
import type { BlockProps, SectionData } from '../../types';
import { useOverlayLayer } from '../../renderer/ThemeProvider';
import { WRITE_REVIEW_EVENT } from '../review_stars/parts';
import type { ReviewFormProps } from './index';
import { guard, rule } from '../../validation';

type FormData = {
    productSlug?: string;
    productTitle?: string;
    photos?: boolean;
    held?: boolean;
};

const read = (data?: SectionData): FormData => (data as { reviews?: FormData } | undefined)?.reviews ?? {};

/** Pick 1 to 5 stars. Real radio buttons, so it works with a keyboard and a screen reader. */
export function StarPicker({ value, onChange, error }: { value: number; onChange: (n: number) => void; error?: string }) {
    return (
        <fieldset className="grid gap-1.5">
            <legend className="text-[13px] font-semibold">Overall rating</legend>
            <div className="flex gap-1" role="radiogroup" aria-label="Rating out of 5">
                {[1, 2, 3, 4, 5].map((n) => (
                    <label key={n} className="cursor-pointer rounded-sf p-1 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-sf-ink/30">
                        <input type="radio" name="rating" value={n} checked={value === n} onChange={() => onChange(n)} className="sr-only" />
                        <span className="sr-only">
                            {n} star{n === 1 ? '' : 's'}
                        </span>
                        <Star aria-hidden="true" className={cx('size-8 transition-colors', n <= value ? 'fill-current text-amber-500' : 'text-sf-muted/50')} />
                    </label>
                ))}
            </div>
            <p className="h-5 text-sm font-medium text-sf-muted" aria-live="polite">
                {['', 'Poor', 'Fair', 'Good', 'Very good', 'Excellent'][value]}
            </p>
            {error && (
                <p role="alert" className="text-sm text-red-600">
                    {error}
                </p>
            )}
        </fieldset>
    );
}

/** The form itself. Used by the product page block and by the page an email link opens. */
export function ReviewFields({ action, photos, held, defaultName = '', needEmail = true, onDone, onClose }: { action: string; photos: boolean; held: boolean; defaultName?: string; needEmail?: boolean; onDone?: () => void; onClose?: () => void }) {
    const form = useForm<{
        rating: number;
        title: string;
        body: string;
        name: string;
        email: string;
        website: string;
        photos: File[];
    }>({
        rating: 0,
        title: '',
        body: '',
        name: defaultName,
        email: '',
        website: '',
        photos: [],
    });
    const flash = (usePage().props as { flash?: { success?: string | null } }).flash;
    const [sent, setSent] = useState(false);

    if (sent && flash?.success) {
        return (
            <div role="status" className="grid gap-4">
                <p className="flex items-start gap-2 rounded-sf bg-sf-subtle p-4 text-sm font-medium">
                    <CheckCircle2 className="mt-0.5 size-4 shrink-0" aria-hidden="true" /> {flash.success}
                </p>
                {onClose && (
                    <button type="button" onClick={onClose} className="sf-btn sf-btn-primary sf-btn-solid w-fit">
                        Done
                    </button>
                )}
            </div>
        );
    }

    return (
        <form
            noValidate
            onSubmit={(e) => {
                e.preventDefault();
                if (
                    !guard(form, {
                        rating: [rule.positive('Choose a star rating.')],
                        title: [rule.max(120)],
                        body: [rule.max(3000)],
                        name: [rule.required(), rule.min(2), rule.max(80)],
                        email: needEmail ? [rule.required(), rule.email(), rule.max(255)] : [rule.email(), rule.max(255)],
                    })
                )
                    return;
                form.post(action, {
                    forceFormData: true,
                    preserveScroll: true,
                    onSuccess: () => {
                        setSent(true);
                        form.reset();
                        onDone?.();
                    },
                });
            }}
            className="grid gap-4"
        >
            <StarPicker value={form.data.rating} onChange={(n) => form.setData('rating', n)} error={form.errors.rating} />
            <TextField label="Add a headline (optional)" name="title" maxLength={120} value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} error={form.errors.title} />
            <div className="grid gap-1.5">
                <label htmlFor="review-body" className="text-[13px] font-semibold">
                    Write your review (optional)
                </label>
                <textarea
                    id="review-body"
                    rows={4}
                    maxLength={3000}
                    value={form.data.body}
                    onChange={(e) => form.setData('body', e.target.value)}
                    className="w-full rounded-sf border border-current/20 bg-sf-surface px-3.5 py-3 text-base text-sf-ink outline-none hover:border-current/40 focus-visible:border-sf-ink focus-visible:ring-2 focus-visible:ring-sf-ink/15"
                />
                {form.errors.body && (
                    <p role="alert" className="text-sm text-red-600">
                        {form.errors.body}
                    </p>
                )}
            </div>
            <div className="grid gap-4 sm:grid-cols-2">
                <TextField
                    label="Your name"
                    name="name"
                    autoComplete="name"
                    maxLength={80}
                    value={form.data.name}
                    onChange={(e) => form.setData('name', e.target.value)}
                    error={form.errors.name}
                    hint="Only your first name and last initial are shown."
                />
                {needEmail && (
                    <TextField label="Email" name="email" type="email" autoComplete="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} error={form.errors.email} hint="Never shown. Used to stop duplicates." />
                )}
            </div>
            {photos && (
                <div className="grid gap-1.5">
                    <label htmlFor="review-photos" className="flex w-fit cursor-pointer items-center gap-2 rounded-sf border border-dashed border-current/30 px-4 py-2.5 text-sm font-semibold hover:bg-sf-subtle">
                        <ImagePlus className="size-4" aria-hidden="true" /> Add photos (up to 3)
                    </label>
                    <input id="review-photos" type="file" accept="image/jpeg,image/png,image/webp" multiple className="sr-only" onChange={(e) => form.setData('photos', Array.from(e.target.files ?? []).slice(0, 3))} />
                    {form.data.photos.length > 0 && <p className="text-xs text-sf-muted">{form.data.photos.map((p) => p.name).join(', ')}</p>}
                    {Object.entries(form.errors)
                        .filter(([k]) => k.startsWith('photos'))
                        .map(([k, m]) => (
                            <p key={k} role="alert" className="text-sm text-red-600">
                                {m}
                            </p>
                        ))}
                </div>
            )}
            {/* Hidden from people; a bot that fills it in is ignored. */}
            <div aria-hidden="true" className="absolute -left-[9999px]">
                <label>
                    Website
                    <input type="text" name="website" tabIndex={-1} autoComplete="off" value={form.data.website} onChange={(e) => form.setData('website', e.target.value)} />
                </label>
            </div>
            <div className="flex flex-wrap items-center gap-3">
                <button type="submit" disabled={form.processing || form.data.rating === 0} className="sf-btn sf-btn-primary sf-btn-solid">
                    {form.processing && <Loader2 className="size-4 animate-spin" />} Submit review
                </button>
                {held && <p className="text-xs text-sf-muted">Reviews appear after the store has read them.</p>}
            </div>
        </form>
    );
}

/**
 * The form lives in a dialog, opened by any "Write a review" button on the page, so the product page shows the
 * reviews and the form stays out of the way until someone wants it. A page with no review list gets its own button.
 */
function ReviewDialog({ props, d, trigger }: { props: ReviewFormProps; d: FormData; trigger: string }) {
    const dialog = useRef<HTMLDialogElement>(null);
    const [hasList, setHasList] = useState<boolean | null>(null);
    const layer = useOverlayLayer();

    const open = () => {
        const el = dialog.current;

        if (el && !el.open) {
            el.showModal();
            // Start at the top of the form, not on the close button.
            el.querySelector<HTMLElement>('[data-first]')?.focus();
            document.body.style.overflow = 'hidden';
        }
    };
    const close = () => dialog.current?.close();

    useEffect(() => {
        setHasList(!!document.getElementById('reviews'));
        const onHash = () => window.location.hash === '#write-review' && open();

        window.addEventListener(WRITE_REVIEW_EVENT, open);
        window.addEventListener('hashchange', onHash);
        onHash();

        return () => {
            window.removeEventListener(WRITE_REVIEW_EVENT, open);
            window.removeEventListener('hashchange', onHash);
            document.body.style.overflow = '';
        };
        // The dialog is drawn into the overlay layer, which exists one render later: wait for it.
    }, [layer]);

    if (!d.productSlug) {
        return null;
    }

    return (
        <>
            {hasList === false && (
                <Container className="max-w-2xl">
                    <button type="button" onClick={open} className={trigger}>
                        Write a review
                    </button>
                </Container>
            )}
            {layer &&
                createPortal(
                    <dialog
                        ref={dialog}
                        aria-labelledby="review-dialog-title"
                        onClose={() => {
                            document.body.style.overflow = '';

                            if (window.location.hash === '#write-review') {
                                history.replaceState(null, '', window.location.pathname + window.location.search);
                            }
                        }}
                        // A click on the dimmed area (the dialog element itself, not its content) closes it.
                        onClick={(e) => e.target === dialog.current && close()}
                        className="m-auto max-h-[92svh] w-[min(40rem,calc(100vw-1.5rem))] overflow-y-auto rounded-sf-lg border-0 bg-sf-surface p-0 text-sf-ink shadow-2xl backdrop:bg-black/60"
                    >
                        <div className="p-5 sm:p-8">
                            <div data-first tabIndex={-1} className="mb-1 flex outline-none items-start justify-between gap-4">
                                <Heading level={2} className="!text-2xl">
                                    <span id="review-dialog-title">{props.heading || 'Write a review'}</span>
                                </Heading>
                                <button type="button" onClick={close} aria-label="Close" className="-mt-1 -mr-2 flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-full hover:bg-sf-subtle">
                                    <X className="size-5" aria-hidden="true" />
                                </button>
                            </div>
                            <p className="mb-5 text-sm text-sf-muted">{props.text || (d.productTitle ? `Tell other shoppers what you think of ${d.productTitle}.` : '')}</p>
                            <ReviewFields action={`/products/${d.productSlug}/reviews`} photos={!!d.photos} held={!!d.held} onClose={close} />
                        </div>
                    </dialog>,
                    layer,
                )}
        </>
    );
}

export function Card({ props, data }: BlockProps<ReviewFormProps>) {
    return <ReviewDialog props={props} d={read(data)} trigger="sf-btn sf-btn-primary sf-btn-solid" />;
}

export function Inline({ props, data }: BlockProps<ReviewFormProps>) {
    return <ReviewDialog props={props} d={read(data)} trigger="sf-btn sf-btn-secondary" />;
}

/** The same dialog; where there is no review list the trigger is a quiet text link. */
export function Minimal({ props, data }: BlockProps<ReviewFormProps>) {
    return <ReviewDialog props={props} d={read(data)} trigger="cursor-pointer text-sm font-semibold underline underline-offset-4" />;
}
