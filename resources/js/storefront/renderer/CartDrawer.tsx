import { Link, router } from '@inertiajs/react';
import { ImageIcon, ShoppingBag, Trash2, Truck, X } from 'lucide-react';
import { useEffect, useState } from 'react';

import { QtyStepper } from '../components/commerce';
import { rupees } from '../components/ui';
import { useStorefront } from './StorefrontContext';
import { t } from '../locale';

/**
 * Slide-out cart, like every modern store. Opens when something is added or the
 * header bag is pressed. It shows free-shipping progress to encourage bigger orders.
 */
export function CartDrawer() {
    const { cartQuote: cart } = useStorefront();
    const [open, setOpen] = useState(false);

    useEffect(() => {
        const show = () => setOpen(true);
        const key = (e: KeyboardEvent) => e.key === 'Escape' && setOpen(false);
        window.addEventListener('sf:cart-open', show);
        window.addEventListener('keydown', key);

        return () => {
            window.removeEventListener('sf:cart-open', show);
            window.removeEventListener('keydown', key);
        };
    }, []);

    useEffect(() => {
        document.documentElement.style.overflow = open ? 'hidden' : '';

        return () => {
            document.documentElement.style.overflow = '';
        };
    }, [open]);

    if (!open || !cart) {
        return null;
    }

    const payable = cart.subtotal - cart.discountTotal;
    const threshold = cart.freeShippingAt;
    const remaining = threshold ? Math.max(0, threshold - payable) : 0;
    const progress = threshold ? Math.min(100, Math.round((payable / threshold) * 100)) : 0;
    const update = (variantId: number, quantity: number) => router.post('/cart/update', { variant_id: variantId, quantity }, { preserveScroll: true, preserveState: true });

    return (
        <div className="fixed inset-0 z-[60] flex" role="dialog" aria-modal="true" aria-label={t('Shopping cart')}>
            <button type="button" aria-label={t('Close cart')} className="absolute inset-0 bg-black/45 backdrop-blur-[1px]" onClick={() => setOpen(false)} />
            <aside className="relative ml-auto flex h-full w-full max-w-md animate-sf-drawer flex-col bg-sf-surface text-sf-ink shadow-2xl">
                <header className="flex items-center justify-between border-b border-current/10 px-5 py-4">
                    <h2 className="sf-heading text-lg">Your cart ({cart.count})</h2>
                    <button type="button" onClick={() => setOpen(false)} aria-label={t('Close')} className="inline-flex size-10 items-center justify-center rounded-full hover:bg-sf-subtle">
                        <X className="size-5" />
                    </button>
                </header>

                {cart.lines.length === 0 ? (
                    <div className="flex flex-1 flex-col items-center justify-center gap-3 px-6 text-center">
                        <span className="flex size-16 items-center justify-center rounded-full bg-sf-subtle text-sf-muted">
                            <ShoppingBag className="size-7" />
                        </span>
                        <p className="sf-heading text-xl">{t('Your cart is empty')}</p>
                        <p className="text-sm text-sf-muted">{t('Find something you love and add it here.')}</p>
                        <button type="button" onClick={() => setOpen(false)} className="sf-btn sf-btn-primary sf-btn-solid mt-2">
                            {t('Continue shopping')}
                        </button>
                    </div>
                ) : (
                    <>
                        {threshold !== null && threshold !== undefined && (
                            <div className="border-b border-current/10 bg-sf-subtle px-5 py-3">
                                <p className="flex items-center gap-2 text-sm font-medium">
                                    <Truck className="size-4 text-sf-brand-text" />
                                    {remaining > 0 ? t('Add {amount} more for free shipping', { amount: rupees(remaining) }) : t('You have unlocked free shipping')}
                                </p>
                                <div className="mt-2 h-1.5 overflow-hidden rounded-full bg-current/10" role="progressbar" aria-valuenow={progress} aria-valuemin={0} aria-valuemax={100}>
                                    <div className="h-full rounded-full bg-sf-brand transition-all duration-500" style={{ width: `${progress}%` }} />
                                </div>
                            </div>
                        )}

                        <ul className="flex-1 divide-y divide-current/10 overflow-y-auto px-5">
                            {cart.lines.map((l) => (
                                <li key={l.variantId} className="flex gap-3 py-4">
                                    <Link href={l.href} onClick={() => setOpen(false)} className="w-20 shrink-0 overflow-hidden rounded-sf bg-sf-subtle">
                                        {l.image ? (
                                            <img src={l.image} alt="" className="aspect-[4/5] w-full object-cover" />
                                        ) : (
                                            <span className="flex aspect-[4/5] items-center justify-center text-sf-muted">
                                                <ImageIcon className="size-6 opacity-40" />
                                            </span>
                                        )}
                                    </Link>
                                    <div className="flex min-w-0 flex-1 flex-col">
                                        <div className="flex justify-between gap-2">
                                            <Link href={l.href} onClick={() => setOpen(false)} className="line-clamp-2 text-sm font-medium hover:underline">
                                                {l.title}
                                            </Link>
                                            <p className="text-sm font-semibold">{rupees(l.total)}</p>
                                        </div>
                                        {l.variantTitle && <p className="text-xs text-sf-muted">{l.variantTitle}</p>}
                                        <div className="mt-auto flex items-center justify-between pt-2">
                                            <QtyStepper label={`Quantity of ${l.title}`} value={l.qty} max={l.maxQty} onChange={(q) => update(l.variantId, q)} />
                                            <button
                                                type="button"
                                                onClick={() => update(l.variantId, 0)}
                                                aria-label={`${t('Remove')} ${l.title}`}
                                                className="inline-flex size-9 items-center justify-center rounded-full text-sf-muted hover:bg-sf-subtle hover:text-sf-ink"
                                            >
                                                <Trash2 className="size-4" />
                                            </button>
                                        </div>
                                    </div>
                                </li>
                            ))}
                        </ul>

                        <footer className="border-t border-current/10 bg-sf-surface px-5 py-4">
                            <p className="flex items-center justify-between text-base font-semibold">
                                <span>{t('Subtotal')}</span>
                                <span>{rupees(cart.subtotal - cart.discountTotal)}</span>
                            </p>
                            <p className="mt-0.5 text-xs text-sf-muted">{t('Shipping and taxes are calculated at checkout.')}</p>
                            <Link href="/checkout" onClick={() => setOpen(false)} className="sf-btn sf-btn-primary sf-btn-solid mt-4 w-full">
                                {t('Checkout')}
                            </Link>
                            <Link href="/cart" onClick={() => setOpen(false)} className="mt-2 block text-center text-sm font-medium underline-offset-4 hover:underline">
                                {t('View full cart')}
                            </Link>
                        </footer>
                    </>
                )}
            </aside>
        </div>
    );
}
