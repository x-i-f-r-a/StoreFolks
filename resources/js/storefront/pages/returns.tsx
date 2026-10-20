import { Head, router, useForm, usePage } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';

import { Container, cx, Heading, SfButton } from '../components/ui';
import { t } from '../locale';
import { StorefrontRenderer } from '../renderer/StorefrontRenderer';
import type { StorefrontPageProps } from '../types';

type Line = { id: number; title: string; variantTitle: string | null; image: string | null; max: number };
type Request = { id: number; kind: 'refund' | 'replacement'; status: string; reason: string; note: string | null; ref: string | null; date: string; items: { title: string; quantity: number }[] };

type Props = Pick<StorefrontPageProps, 'store' | 'fonts' | 'cart' | 'customer' | 'tokens' | 'regions' | 'context' | 'page'> & {
    returns: { token: string; orderNumber: number; refusal: string | null; kinds: ('refund' | 'replacement')[]; reasons: Record<string, string>; items: Line[]; days: number; requests: Request[] };
};

const statusText: Record<string, string> = {
    requested: 'Waiting for the store',
    approved: 'Approved: send the items back as the store told you',
    received: 'The store has your items',
    completed: 'Done',
    rejected: 'Declined',
    cancelled: 'Withdrawn',
};

const field = 'w-full rounded-sf border border-current/20 bg-sf-surface px-3.5 py-3 text-base text-sf-ink outline-none hover:border-current/40 focus-visible:border-sf-ink focus-visible:ring-2 focus-visible:ring-sf-ink/15';

function Form({ r }: { r: Props['returns'] }) {
    const form = useForm<{ kind: string; reason: string; details: string; items: { order_item_id: number; quantity: number }[] }>({ kind: r.kinds[0] ?? 'refund', reason: '', details: '', items: [] });
    const picked = (id: number) => form.data.items.find((i) => i.order_item_id === id);
    const toggle = (id: number, on: boolean) => form.setData('items', on ? [...form.data.items, { order_item_id: id, quantity: 1 }] : form.data.items.filter((i) => i.order_item_id !== id));
    const setQty = (id: number, quantity: number) =>
        form.setData(
            'items',
            form.data.items.map((i) => (i.order_item_id === id ? { ...i, quantity } : i)),
        );
    const error = (form.errors as Record<string, string>).order ?? form.errors.items ?? Object.entries(form.errors).find(([k]) => k.startsWith('items.'))?.[1];

    return (
        <form
            noValidate
            onSubmit={(e) => {
                e.preventDefault();
                if (form.data.items.length === 0 || !form.data.reason) {
                    form.setError({ ...(form.data.items.length === 0 ? { items: t('Choose what you want to send back.') } : {}), ...(form.data.reason ? {} : { reason: t('Choose a reason.') }) });

                    return;
                }

                form.clearErrors();
                form.post(`/returns/${r.token}`, { preserveScroll: true, onSuccess: () => form.reset() });
            }}
            className="grid gap-6"
        >
            <fieldset className="grid gap-3">
                <legend className="mb-1 text-sm font-bold">1. What do you want to send back?</legend>
                {r.items.map((l) => {
                    const p = picked(l.id);

                    return (
                        <div key={l.id} className="flex items-center gap-3 rounded-sf border border-current/15 p-3">
                            <input id={`line-${l.id}`} type="checkbox" checked={!!p} onChange={(e) => toggle(l.id, e.target.checked)} className="size-5 cursor-pointer" />
                            <label htmlFor={`line-${l.id}`} className="flex min-w-0 flex-1 cursor-pointer items-center gap-3">
                                {l.image && <img src={l.image} alt="" className="size-14 shrink-0 rounded-sf object-cover" />}
                                <span className="min-w-0 text-sm">
                                    <span className="block font-semibold">{l.title}</span>
                                    {l.variantTitle && <span className="block text-sf-muted">{l.variantTitle}</span>}
                                </span>
                            </label>
                            {p && l.max > 1 && (
                                <select aria-label={`Quantity of ${l.title}`} value={p.quantity} onChange={(e) => setQty(l.id, Number(e.target.value))} className="cursor-pointer rounded-sf border border-current/20 bg-sf-surface px-2 py-2 text-sm">
                                    {Array.from({ length: l.max }, (_, i) => i + 1).map((n) => (
                                        <option key={n} value={n}>
                                            {n}
                                        </option>
                                    ))}
                                </select>
                            )}
                        </div>
                    );
                })}
            </fieldset>

            <fieldset className="grid gap-3">
                <legend className="mb-1 text-sm font-bold">2. What would you like?</legend>
                <div className="flex flex-wrap gap-3">
                    {r.kinds.map((k) => (
                        <label key={k} className={cx('flex cursor-pointer items-center gap-2 rounded-sf border px-4 py-3 text-sm font-semibold', form.data.kind === k ? 'border-sf-ink bg-sf-subtle' : 'border-current/20')}>
                            <input type="radio" name="kind" value={k} checked={form.data.kind === k} onChange={() => form.setData('kind', k)} />
                            {k === 'refund' ? 'Refund my money' : 'Send a replacement'}
                        </label>
                    ))}
                </div>
            </fieldset>

            <div className="grid gap-1.5">
                <label htmlFor="return-reason" className="text-sm font-bold">
                    3. Why?
                </label>
                <select id="return-reason" value={form.data.reason} onChange={(e) => form.setData('reason', e.target.value)} className={cx(field, 'cursor-pointer')}>
                    <option value="">Choose a reason</option>
                    {Object.entries(r.reasons).map(([k, label]) => (
                        <option key={k} value={k}>
                            {label}
                        </option>
                    ))}
                </select>
                {form.errors.reason && (
                    <p role="alert" className="text-sm text-red-600">
                        {form.errors.reason}
                    </p>
                )}
                <label htmlFor="return-details" className="mt-3 text-sm font-semibold">
                    Tell us more (optional)
                </label>
                <textarea id="return-details" rows={3} maxLength={1000} value={form.data.details} onChange={(e) => form.setData('details', e.target.value)} className={field} />
            </div>

            {error && (
                <p role="alert" className="text-sm text-red-600">
                    {error}
                </p>
            )}
            <div>
                <button type="submit" disabled={form.processing || form.data.items.length === 0} className="sf-btn sf-btn-primary sf-btn-solid disabled:opacity-50">
                    {form.processing ? 'Sending...' : 'Send request'}
                </button>
            </div>
        </form>
    );
}

/** The page behind "Return or replace items": one order, its requests, and a form for a new one. No account needed. */
export default function Returns(props: Props) {
    const { returns: r } = props;
    const flash = (usePage().props as { flash?: { success?: string | null } }).flash;

    return (
        <>
            <Head title={`Returns for order #${r.orderNumber}`}>
                <meta name="robots" content="noindex" />
            </Head>
            <StorefrontRenderer pageProps={{ ...props, context: props.context ?? {} }}>
                <Container className="max-w-2xl py-12">
                    <p className="text-sm text-sf-muted">Order #{r.orderNumber}</p>
                    <Heading level={1} className="!text-2xl">
                        Returns and replacements
                    </Heading>

                    {flash?.success && (
                        <p role="status" className="mt-6 flex items-start gap-2 rounded-sf bg-sf-subtle p-4 text-sm font-medium">
                            <CheckCircle2 className="mt-0.5 size-4 shrink-0" aria-hidden="true" /> {flash.success}
                        </p>
                    )}

                    {r.requests.length > 0 && (
                        <section className="mt-8 grid gap-3" aria-label="Your requests">
                            {r.requests.map((q) => (
                                <div key={q.id} className="rounded-sf-lg border border-current/15 p-4 text-sm">
                                    <p className="font-bold">
                                        Request #{q.id} · {q.kind === 'refund' ? 'Refund' : 'Replacement'}
                                    </p>
                                    <p className="mt-1 text-sf-muted">{q.items.map((i) => `${i.quantity} x ${i.title}`).join(', ')}</p>
                                    <p className="mt-2 font-semibold">{statusText[q.status] ?? q.status}</p>
                                    {q.note && <p className="mt-1">Note from the store: {q.note}</p>}
                                    {q.ref && <p className="mt-1">Replacement: {q.ref}</p>}
                                    {q.status === 'requested' && (
                                        <button type="button" onClick={() => router.post(`/returns/${r.token}/${q.id}/cancel`, {}, { preserveScroll: true })} className="mt-2 cursor-pointer font-semibold underline">
                                            Withdraw this request
                                        </button>
                                    )}
                                </div>
                            ))}
                        </section>
                    )}

                    <section className="mt-8">
                        {r.refusal ? (
                            <p className="rounded-sf bg-sf-subtle p-4 text-sm">{r.refusal}</p>
                        ) : (
                            <>
                                <p className="mb-5 text-sm text-sf-muted">You can ask within {r.days} days of delivery. The store will email you its decision.</p>
                                <Form r={r} />
                            </>
                        )}
                    </section>

                    <div className="mt-8">
                        <SfButton link={{ kind: 'url', href: `/orders/${r.token}` }} variant="secondary">
                            Back to your order
                        </SfButton>
                    </div>
                </Container>
            </StorefrontRenderer>
        </>
    );
}
