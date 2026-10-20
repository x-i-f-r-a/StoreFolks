import { router, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, Lock, Trash2, Truck } from 'lucide-react';
import { useState } from 'react';

import { ErrorBanner, QtyStepper } from '../../components/commerce';
import { Container, cx, Heading, Img, rupees, SfButton, SfLink } from '../../components/ui';
import { useStorefront } from '../../renderer/StorefrontContext';
import type { BlockProps, CartData, CartLine } from '../../types';
import type { CartViewProps } from './index';
import { convertedPrices, inr, t } from '../../locale';
import { guard, rule } from '../../validation';

const useCart = (): CartData | undefined => useStorefront().context.cart;

function Line({ line, compact = false }: { line: CartLine; compact?: boolean }) {
    const update = (quantity: number) => router.post('/cart/update', { variant_id: line.variantId, quantity }, { preserveScroll: true });

    return (
        <li className="flex gap-4 rounded-sf-lg border border-current/10 bg-sf-surface p-3 text-sf-ink shadow-sm sm:p-4">
            <SfLink link={{ kind: 'product', href: line.href }} className={cx('shrink-0', compact ? 'w-16' : 'w-24 sm:w-32')}>
                <Img image={line.image ? { url: line.image, alt: line.title } : null} ratio="aspect-square" className="rounded-sf" />
            </SfLink>
            <div className="flex min-w-0 flex-1 flex-col gap-2">
                <div className="flex items-start justify-between gap-3">
                    <div className="min-w-0">
                        <SfLink link={{ kind: 'product', href: line.href }} className="line-clamp-2 font-medium hover:underline">
                            {line.title}
                        </SfLink>
                        {line.variantTitle && <p className="text-sm text-sf-muted">{line.variantTitle}</p>}
                        <p className="text-sm text-sf-muted">{rupees(line.unitPrice)} each</p>
                    </div>
                    <p className="shrink-0 font-semibold">{rupees(line.total)}</p>
                </div>
                <div className="flex items-center justify-between">
                    <QtyStepper label={`Quantity of ${line.title}`} value={line.qty} max={line.maxQty} onChange={update} />
                    <button type="button" onClick={() => update(0)} aria-label={`${t('Remove')} ${line.title}`} className="inline-flex size-10 items-center justify-center rounded-sf text-sf-muted hover:bg-sf-subtle hover:text-sf-ink">
                        <Trash2 className="size-4" />
                    </button>
                </div>
            </div>
        </li>
    );
}

function DiscountBox({ cart }: { cart: CartData }) {
    const form = useForm({ code: '' });
    const error = cart.discountError ?? (form.errors as Record<string, string>).discount_code;

    if (cart.discountCode) {
        return (
            <p className="flex items-center justify-between rounded-sf bg-emerald-50 px-3 py-2 text-sm text-emerald-900">
                <span>
                    {t('Code')}
                    <strong>{cart.discountCode}</strong> applied
                </span>
                <button type="button" className="font-semibold underline" onClick={() => router.post('/cart/discount', { code: '' }, { preserveScroll: true })}>
                    {t('Remove')}
                </button>
            </p>
        );
    }

    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                if (!guard(form, { code: [rule.pattern(/^[A-Za-z0-9_-]{1,40}$/, t('Enter a valid code.'))] })) return;
                form.post('/cart/discount', { preserveScroll: true, onSuccess: () => form.reset() });
            }}
        >
            <label htmlFor="discount" className="sr-only">
                {t('Discount code')}
            </label>
            <div className="flex gap-2">
                <input
                    id="discount"
                    value={form.data.code}
                    onChange={(e) => form.setData('code', e.target.value.toUpperCase())}
                    placeholder={t('Discount code')}
                    autoCapitalize="characters"
                    className="h-11 min-w-0 flex-1 rounded-sf border border-current/20 bg-sf-surface px-3.5 text-sm tracking-wide text-sf-ink outline-none placeholder:text-sf-muted/70 focus-visible:border-sf-ink focus-visible:ring-2 focus-visible:ring-sf-ink/15"
                />
                <button
                    type="submit"
                    disabled={!form.data.code || form.processing}
                    className="min-h-11 cursor-pointer rounded-sf bg-sf-ink px-5 text-sm font-semibold text-sf-surface transition-opacity hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-40"
                >
                    {t('Apply')}
                </button>
            </div>
            {error && (
                <p role="alert" className="mt-2 text-sm text-red-600">
                    {error}
                </p>
            )}
        </form>
    );
}

/** Offers from apps (reward coins, store credit) as small cards above the discount box. */
function Perks({ cart }: { cart: CartData }) {
    const [busy, setBusy] = useState<string | null>(null);

    if (!cart.perks?.length) {
        return null;
    }

    return (
        <div className="mb-4 grid gap-3">
            {cart.perks.map((p) => (
                <div key={p.id} className="rounded-sf border border-current/15 bg-sf-subtle p-3.5 text-sm">
                    <p className="font-semibold">{p.title}</p>
                    <p className="mt-0.5 text-sf-muted">{p.text}</p>
                    {p.button && p.href && (
                        <button
                            type="button"
                            disabled={busy === p.id}
                            onClick={() => {
                                if (p.method === 'get') {
                                    window.location.href = p.href as string;

                                    return;
                                }

                                setBusy(p.id);
                                router.post(p.href as string, {}, { preserveScroll: true, onFinish: () => setBusy(null) });
                            }}
                            className="mt-2.5 min-h-10 cursor-pointer rounded-sf bg-sf-ink px-4 text-sm font-semibold text-sf-surface transition-opacity hover:opacity-90 disabled:opacity-50"
                        >
                            {p.button}
                        </button>
                    )}
                </div>
            ))}
        </div>
    );
}

function Summary({ cart, props }: { cart: CartData; props: CartViewProps }) {
    return (
        <div className="rounded-sf-lg border border-current/10 bg-sf-surface p-5 text-sf-ink shadow-sm sm:p-6">
            <h2 className="mb-4 text-lg font-bold">{t('Order summary')}</h2>
            <Perks cart={cart} />
            {props.showDiscountBox !== false && (
                <div className="mb-4">
                    <DiscountBox cart={cart} />
                </div>
            )}
            <dl className="space-y-2 text-sm">
                <div className="flex justify-between">
                    <dt>{t('Subtotal')}</dt>
                    <dd>{rupees(cart.subtotal)}</dd>
                </div>
                {cart.discountTotal > 0 && (
                    <div className="flex justify-between text-emerald-700">
                        <dt>{t('Discount')}</dt>
                        <dd>-{rupees(cart.discountTotal)}</dd>
                    </div>
                )}
                <div className="flex justify-between text-sf-muted">
                    <dt>{t('Shipping')}</dt>
                    <dd>{t('Calculated at checkout')}</dd>
                </div>
            </dl>
            <p className="mt-3 flex justify-between border-t border-current/10 pt-3 text-base font-bold">
                <span>{t('Estimated total')}</span>
                <span>{rupees(cart.subtotal - cart.discountTotal)}</span>
            </p>
            {cart.taxIncluded && <p className="mt-1 text-xs text-sf-muted">{t('Inclusive of all taxes')}</p>}
            {convertedPrices() && (
                <p className="mt-1 text-xs text-sf-muted">
                    {t('Charged in rupees')}: {inr(cart.subtotal - cart.discountTotal)}
                </p>
            )}
            <div className="mt-5">
                <SfButton link={{ kind: 'url', href: '/checkout' }} className="w-full gap-2 !min-h-14 shadow-md">
                    <Lock className="size-4" aria-hidden="true" />
                    {t('Checkout')}
                </SfButton>
                <p className="mt-3 text-center text-xs text-sf-muted">{t('Secure checkout')}</p>
            </div>
        </div>
    );
}

/** How close the cart is to free delivery, when the store offers it. */
function FreeShipping({ cart }: { cart: CartData }) {
    const goal = cart.freeShippingAt ?? 0;

    if (!goal) {
        return null;
    }

    const value = cart.subtotal - cart.discountTotal;
    const left = goal - value;
    const pct = Math.max(0, Math.min(100, (value / goal) * 100));

    return (
        <div className="mb-5 rounded-sf-lg border border-current/10 bg-sf-surface p-4 text-sf-ink shadow-sm">
            <p className="flex items-center gap-2 text-sm font-medium">
                <Truck className="size-4 text-sf-brand-text" aria-hidden="true" />
                {left > 0 ? (
                    <span>
                        {t('Add')}
                        <strong>{rupees(left)}</strong> more for free delivery
                    </span>
                ) : (
                    <span>{t('You have free delivery on this order')}</span>
                )}
            </p>
            <div className="mt-3 h-2 overflow-hidden rounded-full bg-sf-subtle" role="progressbar" aria-valuenow={Math.round(pct)} aria-valuemin={0} aria-valuemax={100} aria-label={t('Progress to free delivery')}>
                <div className="h-full rounded-full bg-sf-brand transition-all duration-500" style={{ width: `${pct}%` }} />
            </div>
        </div>
    );
}

function Empty() {
    return (
        <Container className="py-10 text-center">
            <Heading level={1}>{t('Your cart is empty')}</Heading>
            <p className="mt-2 text-sf-muted">{t('Looks like you have not added anything yet.')}</p>
            <div className="mt-6">
                <SfButton link={{ kind: 'home', href: '/' }}>{t('Continue shopping')}</SfButton>
            </div>
        </Container>
    );
}

function Layout({ props, layout }: { props: CartViewProps; layout: 'page' | 'compact' | 'minimal' }) {
    const cart = useCart();
    const errors = usePage().props.errors as Record<string, string> | undefined;

    if (!cart) {
        return null;
    }

    if (cart.lines.length === 0) {
        return <Empty />;
    }

    const lines = (
        <ul className="grid gap-3">
            {cart.lines.map((l) => (
                <Line key={l.variantId} line={l} compact={layout !== 'page'} />
            ))}
        </ul>
    );

    return (
        <Container className={layout === 'page' ? '' : 'max-w-2xl'}>
            <div className={cx('mb-6 flex flex-wrap items-end justify-between gap-3', layout === 'minimal' && 'justify-center text-center')}>
                <Heading level={1} className="!text-3xl sm:!text-4xl">
                    {props.heading || t('Your cart')}
                    <span className="ml-3 align-middle text-base font-normal text-sf-muted">
                        {cart.count} {cart.count === 1 ? t('item') : t('items')}
                    </span>
                </Heading>
                {layout !== 'minimal' && (
                    <SfLink link={{ kind: 'home', href: '/' }} className="inline-flex items-center gap-1.5 text-sm font-semibold hover:underline">
                        <ArrowLeft className="size-4" aria-hidden="true" />
                        {t('Continue shopping')}
                    </SfLink>
                )}
            </div>
            <FreeShipping cart={cart} />
            <ErrorBanner>{errors?.cart}</ErrorBanner>
            {layout === 'page' ? (
                <div className="grid items-start gap-8 lg:grid-cols-[1fr_22rem]">
                    {lines}
                    <div className="lg:sticky lg:top-24">
                        <Summary cart={cart} props={props} />
                    </div>
                </div>
            ) : (
                <div className="space-y-6">
                    {lines}
                    <Summary cart={cart} props={props} />
                </div>
            )}
        </Container>
    );
}

export const Page = ({ props }: BlockProps<CartViewProps>) => <Layout props={props} layout="page" />;
export const Compact = ({ props }: BlockProps<CartViewProps>) => <Layout props={props} layout="compact" />;
export const Minimal = ({ props }: BlockProps<CartViewProps>) => <Layout props={props} layout="minimal" />;
