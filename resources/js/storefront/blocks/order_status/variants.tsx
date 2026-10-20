import { router } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import { useEffect } from 'react';

import { Container, cx, Heading, Img, rupees, SfButton } from '../../components/ui';
import { useStorefront } from '../../renderer/StorefrontContext';
import type { BlockProps, OrderContext } from '../../types';
import type { OrderStatusProps } from './index';
import { t } from '../../locale';

const paymentText: Record<string, string> = {
    pending: 'Payment pending',
    paid: 'Paid',
    partially_refunded: 'Partly refunded',
    refunded: 'Refunded',
};

const fulfilmentText: Record<string, string> = {
    unfulfilled: 'Getting ready',
    partial: 'Partly shipped',
    fulfilled: 'Shipped',
};

function Items({ order }: { order: OrderContext }) {
    return (
        <ul className="divide-y divide-current/10">
            {order.items.map((i, idx) => (
                <li key={idx} className="flex items-center gap-3 py-3 text-sm">
                    <div className="relative w-14 shrink-0">
                        <Img image={i.image ? { url: i.image, alt: '' } : null} ratio="aspect-square" className="rounded-sf" />
                        <span className="absolute -top-2 -right-2 flex size-5 items-center justify-center rounded-full bg-sf-ink text-[11px] font-bold text-sf-surface">{i.quantity}</span>
                    </div>
                    <div className="min-w-0 flex-1">
                        <p className="font-medium">{i.title}</p>
                        {i.variantTitle && <p className="text-xs text-sf-muted">{i.variantTitle}</p>}
                    </div>
                    <p className="font-medium">{rupees(i.total)}</p>
                </li>
            ))}
        </ul>
    );
}

function Totals({ order }: { order: OrderContext }) {
    const row = (label: string, value: string, strong = false) => (
        <div className={cx('flex justify-between', strong && 'border-t border-current/10 pt-2 text-base font-bold')}>
            <dt>{label}</dt>
            <dd>{value}</dd>
        </div>
    );

    return (
        <dl className="space-y-1.5 text-sm">
            {row('Subtotal', rupees(order.subtotal))}
            {order.discount > 0 && row('Discount', `-${rupees(order.discount)}`)}
            {row('Shipping', order.shipping === 0 ? 'Free' : rupees(order.shipping))}
            {order.codFee > 0 && row('Cash on delivery fee', rupees(order.codFee))}
            {order.tax > 0 && row(order.taxIncluded ? 'Includes GST' : 'GST', rupees(order.tax))}
            {row('Total', rupees(order.total), true)}
        </dl>
    );
}

/** A food order's progress, from the kitchen. It checks for news every 20 seconds until the order is finished. */
function Tracker({ order }: { order: OrderContext }) {
    const tracker = order.apps?.restaurant?.tracker;
    const live = tracker && !tracker.finished;

    useEffect(() => {
        if (!live) {
            return;
        }

        const id = setInterval(() => router.reload(), 20000);

        return () => clearInterval(id);
    }, [live]);

    if (!tracker) {
        return null;
    }

    return (
        <section aria-label={t('Order progress')} className="rounded-sf-lg border border-current/10 bg-sf-subtle p-4 sm:p-5">
            <p className="text-sm font-semibold" role="status" aria-live="polite">
                {t(tracker.label)}
                {tracker.table && (
                    <span className="font-normal text-sf-muted">
                        {' · '}
                        {t('Table')} {tracker.table}
                    </span>
                )}
            </p>
            <ol className="mt-4 grid grid-cols-4 gap-2">
                {tracker.steps.map((s) => (
                    <li key={s.label} aria-current={s.state === 'current' ? 'step' : undefined} className="min-w-0">
                        <span className={cx('block h-1.5 rounded-full', s.state === 'next' ? 'bg-current/15' : 'bg-sf-brand', s.state === 'current' && !tracker.finished && 'animate-pulse')} />
                        <span className={cx('mt-2 block text-xs leading-tight', s.state === 'next' ? 'text-sf-muted' : 'font-semibold')}>{t(s.label)}</span>
                    </li>
                ))}
            </ol>
        </section>
    );
}

function Details({ order }: { order: OrderContext }) {
    return (
        <div className="grid gap-6">
            <Tracker order={order} />
            <DetailsGrid order={order} />
        </div>
    );
}

function DetailsGrid({ order }: { order: OrderContext }) {
    const tracker = order.apps?.restaurant?.tracker;

    return (
        <div className="grid gap-6 sm:grid-cols-2">
            {order.address && (
                <div>
                    <h2 className="mb-1 text-sm font-bold">{t('Delivering to')}</h2>
                    <address className="text-sm text-sf-muted not-italic">
                        {order.address.name}
                        {order.address.lines.map((l) => (
                            <span key={l} className="block">
                                {l}
                            </span>
                        ))}
                    </address>
                </div>
            )}
            <div>
                <h2 className="mb-1 text-sm font-bold">{t('Status')}</h2>
                <p className="text-sm text-sf-muted">
                    {order.status === 'cancelled' ? 'Cancelled' : tracker ? t(tracker.label) : (fulfilmentText[order.fulfillmentStatus] ?? order.fulfillmentStatus)}
                    {' · '}
                    {paymentText[order.paymentStatus] ?? order.paymentStatus}
                </p>
                {order.paymentMethod === 'cod' && order.paymentStatus === 'pending' && <p className="mt-1 text-sm font-medium">Pay {rupees(order.total)} when your order arrives.</p>}
                {order.tracking.map((t, i) => (
                    <p key={i} className="mt-2 text-sm">
                        {t.company && <span className="text-sf-muted">{t.company}: </span>}
                        {t.url ? (
                            <a href={t.url} target="_blank" rel="noopener noreferrer" className="font-mono underline">
                                {t.number ?? 'Track'}
                            </a>
                        ) : (
                            <span className="font-mono">{t.number}</span>
                        )}
                    </p>
                ))}
                {order.links?.map((l) => (
                    <p key={l.href} className="mt-3 text-sm">
                        <a href={l.href} className="font-semibold underline">
                            {l.label}
                        </a>
                    </p>
                ))}
            </div>
        </div>
    );
}

function useOrder() {
    return useStorefront().context.order;
}

export function Simple({ props }: BlockProps<OrderStatusProps>) {
    const order = useOrder();

    if (!order) {
        return null;
    }

    return (
        <Container className="max-w-2xl">
            <p className="text-sm font-semibold text-sf-brand-text">Order #{order.number}</p>
            <Heading level={1} className="mt-1">
                {props.heading}
            </Heading>
            {props.message && <p className="mt-2 text-sf-muted">{props.message}</p>}
            <div className="mt-8 space-y-8">
                <Details order={order} />
                <Items order={order} />
                <Totals order={order} />
                <SfButton link={{ kind: 'home', href: '/' }} variant="secondary">
                    {t('Continue shopping')}
                </SfButton>
            </div>
        </Container>
    );
}

export function Receipt({ props }: BlockProps<OrderStatusProps>) {
    const order = useOrder();

    if (!order) {
        return null;
    }

    return (
        <Container className="max-w-xl">
            <div className="rounded-sf-lg border-2 border-dashed border-current/25 bg-sf-surface p-6 text-sf-ink sm:p-8">
                <div className="text-center">
                    <p className="text-xs font-bold tracking-widest text-sf-muted uppercase">Order #{order.number}</p>
                    <Heading level={2} className="mt-2">
                        {props.heading}
                    </Heading>
                    {props.message && <p className="mt-2 text-sm text-sf-muted">{props.message}</p>}
                </div>
                <div className="my-6 border-t border-dashed border-current/25" />
                <Items order={order} />
                <div className="my-6 border-t border-dashed border-current/25" />
                <Totals order={order} />
                <div className="my-6 border-t border-dashed border-current/25" />
                <Details order={order} />
            </div>
            <div className="mt-6 text-center">
                <SfButton link={{ kind: 'home', href: '/' }}>{t('Continue shopping')}</SfButton>
            </div>
        </Container>
    );
}

export function Friendly({ props }: BlockProps<OrderStatusProps>) {
    const order = useOrder();

    if (!order) {
        return null;
    }

    return (
        <Container className="max-w-2xl">
            <div className="flex flex-col items-center text-center">
                <span className="flex size-16 items-center justify-center rounded-full bg-sf-brand/10 text-sf-brand-text">
                    <CheckCircle2 className="size-9" aria-hidden="true" />
                </span>
                <Heading level={1} className="mt-4">
                    {props.heading}
                </Heading>
                <p className="mt-2 text-sf-muted">Order #{order.number}</p>
                {props.message && <p className="mt-2 max-w-md text-sf-muted">{props.message}</p>}
            </div>
            <div className="mt-10 space-y-8 rounded-sf-lg bg-sf-subtle p-5 text-sf-ink sm:p-8">
                <Items order={order} />
                <Totals order={order} />
                <Details order={order} />
            </div>
            <div className="mt-8 text-center">
                <SfButton link={{ kind: 'home', href: '/' }}>{t('Keep shopping')}</SfButton>
            </div>
        </Container>
    );
}
