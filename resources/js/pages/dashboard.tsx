import { Head, Link, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowDownRight,
    ArrowUpRight,
    Check,
    ChevronRight,
    Copy,
    ExternalLink,
    FileEdit,
    PackageX,
    Plus,
    ReceiptText,
    Truck,
    Wallet,
} from 'lucide-react';
import { useState } from 'react';
import type { LucideIcon } from 'lucide-react';

import { AreaChart } from '@/components/admin/area-chart';
import { Hint } from '@/components/admin/hint';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { useClipboard } from '@/hooks/use-clipboard';
import { formatDate, formatMoney, formatMoneyWhole } from '@/lib/format';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { index as ordersIndex, show as showOrder } from '@/routes/orders';
import { create as createProduct, index as productsIndex } from '@/routes/products';

type SetupStep = {
    key: string;
    title: string;
    description: string;
    done: boolean;
    href: string | null;
};

type Figures = { sales: number; orders: number; average_order_value: number; customers: number };

type Props = {
    setupGuide: SetupStep[];
    attention: { toShip: number; unpaid: number; outOfStock: number; lowStock: number; drafts: number };
    stats: Figures;
    previous: Figures;
    topProducts: { title: string; quantity: number; revenue: number }[];
    series: { date: string; sales: number; orders: number }[];
    recentOrders: {
        id: number;
        number: number;
        email: string | null;
        status: string;
        payment_status: string;
        fulfillment_status: string;
        total: number;
        placed_at: string;
    }[];
};

const card = 'rounded-xl bg-card shadow-card';

/** Percent change against the previous period; null when there is nothing to compare with. */
function change(now: number, before: number): number | null {
    return before === 0 ? null : Math.round(((now - before) / before) * 100);
}

function Delta({ value }: { value: number | null }) {
    if (value === null) {
        return <span className="text-xs text-muted-foreground">Nothing to compare yet</span>;
    }

    const up = value >= 0;
    const Icon = up ? ArrowUpRight : ArrowDownRight;

    return (
        <span className="flex items-center gap-1.5 text-xs text-muted-foreground">
            <span className={cn('inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 font-semibold', up ? 'bg-success-soft text-success' : 'bg-destructive-soft text-destructive')}>
                <Icon className="size-3" aria-hidden="true" />
                {Math.abs(value)}%
            </span>
            vs the 30 days before
        </span>
    );
}

function Stat({ label, value, delta, hint }: { label: string; value: string; delta: number | null; hint?: string }) {
    return (
        <div className={cn(card, 'p-4 sm:p-5')}>
            <p className="flex items-center gap-1.5 text-sm font-medium text-muted-foreground">
                {label}
                {hint && (
                    <Hint label={hint}>
                        <span tabIndex={0} className="cursor-help rounded-full text-xs outline-none focus-visible:ring-2 focus-visible:ring-ring" aria-label={hint}>
                            ⓘ
                        </span>
                    </Hint>
                )}
            </p>
            <p className="mt-2 font-display text-3xl font-semibold tracking-tight tabular-nums">{value}</p>
            <div className="mt-2">
                <Delta value={delta} />
            </div>
        </div>
    );
}

/** What needs a decision today. Only real, current counts. */
function Attention({ data }: { data: Props['attention'] }) {
    const items: { icon: LucideIcon; count: number; label: string; href: string; tone: string }[] = [
        { icon: Truck, count: data.toShip, label: data.toShip === 1 ? 'order to ship' : 'orders to ship', href: '/orders?view=unfulfilled', tone: 'text-warning bg-warning-soft' },
        { icon: Wallet, count: data.unpaid, label: data.unpaid === 1 ? 'order waiting for payment' : 'orders waiting for payment', href: '/orders?view=unpaid', tone: 'text-info bg-info-soft' },
        { icon: PackageX, count: data.outOfStock, label: data.outOfStock === 1 ? 'product out of stock' : 'products out of stock', href: '/inventory', tone: 'text-destructive bg-destructive-soft' },
        { icon: AlertTriangle, count: data.lowStock, label: data.lowStock === 1 ? 'product running low' : 'products running low', href: '/inventory', tone: 'text-warning bg-warning-soft' },
        { icon: FileEdit, count: data.drafts, label: data.drafts === 1 ? 'draft product not published' : 'draft products not published', href: '/products?status=draft', tone: 'text-muted-foreground bg-muted' },
    ].filter((i) => i.count > 0);

    return (
        <section className={cn(card, 'overflow-hidden')} aria-labelledby="attention">
            <h2 id="attention" className="px-4 pt-4 pb-2 font-semibold sm:px-5">
                Needs your attention
            </h2>
            {items.length === 0 ? (
                <p className="flex items-center gap-2 px-4 pb-5 text-sm text-muted-foreground sm:px-5">
                    <Check className="size-4 text-success" aria-hidden="true" /> You are all caught up. New orders and stock alerts show here.
                </p>
            ) : (
                <ul className="pb-1">
                    {items.map((i) => (
                        <li key={i.label}>
                            <Link href={i.href} className="group flex items-center gap-3 px-4 py-2.5 transition-colors hover:bg-accent/60 sm:px-5">
                                <span className={cn('flex size-8 shrink-0 items-center justify-center rounded-lg', i.tone)}>
                                    <i.icon className="size-4" />
                                </span>
                                <span className="text-sm">
                                    <strong className="font-semibold tabular-nums">{i.count}</strong> {i.label}
                                </span>
                                <ChevronRight className="ml-auto size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}

function SetupGuide({ steps }: { steps: SetupStep[] }) {
    const [showDone, setShowDone] = useState(false);
    const doneCount = steps.filter((s) => s.done).length;
    const progress = Math.round((doneCount / steps.length) * 100);
    const visible = steps.filter((s) => showDone || !s.done);

    return (
        <section aria-labelledby="setup-guide" className={cn(card, 'overflow-hidden')}>
            <div className="px-4 pt-4 pb-3 sm:px-5">
                <div className="flex items-baseline justify-between gap-3">
                    <h2 id="setup-guide" className="font-semibold">
                        Get ready to sell
                    </h2>
                    <span className="text-xs font-semibold text-muted-foreground tabular-nums">
                        {doneCount} of {steps.length} done
                    </span>
                </div>
                <div className="mt-3 h-1.5 overflow-hidden rounded-full bg-muted" role="progressbar" aria-valuemin={0} aria-valuemax={100} aria-valuenow={progress} aria-label="Setup progress">
                    <div className="h-full rounded-full bg-brand transition-[width] duration-500 ease-[var(--ease-standard)]" style={{ width: `${progress}%` }} />
                </div>
            </div>
            <ul>
                {visible.map((step) => {
                    const body = (
                        <>
                            <span className={cn('flex size-5 shrink-0 items-center justify-center rounded-full border-2', step.done ? 'border-brand bg-brand text-brand-foreground' : 'border-dashed border-muted-foreground/40')}>
                                {step.done && <Check className="size-3" />}
                            </span>
                            <span className="min-w-0 flex-1">
                                <span className={cn('block text-sm font-semibold', step.done && 'text-muted-foreground line-through')}>{step.title}</span>
                                <span className="block truncate text-xs text-muted-foreground">{step.description}</span>
                            </span>
                            {!step.done && step.href && <ChevronRight className="size-4 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-0.5" />}
                        </>
                    );

                    return (
                        <li key={step.key} className="border-t">
                            {step.href && !step.done ? (
                                <Link href={step.href} className="group flex items-center gap-3 px-4 py-3 transition-colors hover:bg-accent/60 sm:px-5">
                                    {body}
                                </Link>
                            ) : (
                                <div className="flex items-center gap-3 px-4 py-3 sm:px-5">{body}</div>
                            )}
                        </li>
                    );
                })}
            </ul>
            {doneCount > 0 && (
                <button type="button" onClick={() => setShowDone(!showDone)} className="w-full cursor-pointer border-t px-5 py-2.5 text-left text-xs font-semibold text-muted-foreground transition-colors hover:bg-accent/60">
                    {showDone ? 'Hide completed steps' : `Show ${doneCount} completed step${doneCount === 1 ? '' : 's'}`}
                </button>
            )}
        </section>
    );
}

export default function Dashboard({ setupGuide, attention, stats, previous, topProducts, series, recentOrders }: Props) {
    const { store, auth } = usePage().props;
    const [copiedText, copy] = useClipboard();
    const allDone = setupGuide.every((s) => s.done);
    const firstName = auth.user.name.split(' ')[0];
    const hasSales = stats.orders > 0;
    const hour = new Date().getHours();
    const greeting = hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening';
    const maxRevenue = Math.max(1, ...topProducts.map((p) => p.revenue));

    return (
        <>
            <Head title="Overview" />
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div className="min-w-0">
                        <p className="text-xs font-semibold tracking-[0.14em] text-brand uppercase">Overview</p>
                        <h1 className="mt-1 truncate font-display text-[1.75rem] leading-tight font-semibold tracking-tight sm:text-3xl">
                            {greeting}, {firstName}
                        </h1>
                        {store && (
                            <p className="mt-1 flex items-center gap-1.5 text-sm text-muted-foreground">
                                {store.name} · <span className="truncate">{store.domain}</span>
                                <Hint label="Copy store address">
                                    <Button type="button" variant="ghost" size="icon-sm" className="size-6" aria-label="Copy store address" onClick={() => copy(store.domain)}>
                                        {copiedText === store.domain ? <Check className="text-success" /> : <Copy />}
                                    </Button>
                                </Hint>
                            </p>
                        )}
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild>
                            <Link href={createProduct()}>
                                <Plus /> Add product
                            </Link>
                        </Button>
                        {store && (
                            <Button asChild variant="outline">
                                <a href={`https://${store.domain}`} target="_blank" rel="noreferrer">
                                    <ExternalLink /> View store
                                </a>
                            </Button>
                        )}
                    </div>
                </header>

                <div className={cn('grid items-start gap-6', !allDone && 'lg:grid-cols-[1fr_1.15fr]')}>
                    <Attention data={attention} />
                    {!allDone && <SetupGuide steps={setupGuide} />}
                </div>

                <section aria-label="Store performance" className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <Stat label="Net sales" value={formatMoneyWhole(stats.sales)} delta={change(stats.sales, previous.sales)} hint="Sales in the last 30 days, minus refunds. Cancelled orders are left out." />
                    <Stat label="Orders" value={String(stats.orders)} delta={change(stats.orders, previous.orders)} />
                    <Stat label="Avg. order value" value={formatMoneyWhole(stats.average_order_value)} delta={change(stats.average_order_value, previous.average_order_value)} />
                    <Stat label="New customers" value={String(stats.customers)} delta={change(stats.customers, previous.customers)} />
                </section>

                <div className="grid gap-6 lg:grid-cols-[1.7fr_1fr]">
                    <section className={cn(card, 'p-4 sm:p-5')}>
                        <div className="mb-4 flex items-baseline justify-between gap-3">
                            <h2 className="font-semibold">Sales, last 30 days</h2>
                            <p className="font-display text-lg font-semibold tabular-nums">{formatMoneyWhole(stats.sales)}</p>
                        </div>
                        {hasSales ? (
                            <AreaChart series={series} />
                        ) : (
                            <div className="flex h-48 flex-col items-center justify-center gap-1 rounded-lg border border-dashed text-center">
                                <p className="text-sm font-medium">No sales yet</p>
                                <p className="max-w-xs text-xs text-muted-foreground">Your sales chart appears here after your first order.</p>
                            </div>
                        )}
                    </section>

                    <section className={cn(card, 'p-4 sm:p-5')}>
                        <div className="mb-4 flex items-baseline justify-between">
                            <h2 className="font-semibold">Top products</h2>
                            <Link href={productsIndex()} className="text-sm font-medium text-brand hover:underline">
                                All products
                            </Link>
                        </div>
                        {topProducts.length === 0 ? (
                            <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">Your best sellers show up here.</p>
                        ) : (
                            <ol className="space-y-4">
                                {topProducts.map((p, i) => (
                                    <li key={p.title}>
                                        <div className="flex items-baseline justify-between gap-3 text-sm">
                                            <span className="min-w-0 truncate font-medium">
                                                <span className="mr-2 text-muted-foreground tabular-nums">{i + 1}</span>
                                                {p.title}
                                            </span>
                                            <span className="shrink-0 font-semibold tabular-nums">{formatMoneyWhole(p.revenue)}</span>
                                        </div>
                                        <div className="mt-1.5 h-1 overflow-hidden rounded-full bg-muted">
                                            <div className="h-full rounded-full bg-brand" style={{ width: `${(p.revenue / maxRevenue) * 100}%` }} />
                                        </div>
                                        <p className="mt-1 text-xs text-muted-foreground">{p.quantity} sold</p>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </section>
                </div>

                <section className={cn(card, 'overflow-hidden')}>
                    <div className="flex items-center justify-between px-4 pt-4 pb-2 sm:px-5">
                        <h2 className="font-semibold">Recent orders</h2>
                        {recentOrders.length > 0 && (
                            <Link href={ordersIndex()} className="text-sm font-medium text-brand hover:underline">
                                View all
                            </Link>
                        )}
                    </div>
                    {recentOrders.length === 0 ? (
                        <div className="p-8 text-center">
                            <span className="mx-auto flex size-12 items-center justify-center rounded-xl bg-muted shadow-hairline">
                                <ReceiptText className="size-5" />
                            </span>
                            <h3 className="mt-4 font-display text-lg font-semibold">No orders yet</h3>
                            <p className="mx-auto mt-1 max-w-sm text-sm text-muted-foreground">Your recent orders will show up here once customers start buying from your store.</p>
                        </div>
                    ) : (
                        <ul>
                            {recentOrders.map((o) => (
                                <li key={o.id} className="border-t">
                                    <Link href={showOrder(o.id)} className="flex flex-wrap items-center gap-x-3 gap-y-1 px-4 py-3 transition-colors hover:bg-accent/60 sm:px-5">
                                        <span className="w-16 font-semibold tabular-nums">#{o.number}</span>
                                        <span className="min-w-0 flex-1 truncate text-sm text-muted-foreground">{o.email ?? formatDate(o.placed_at)}</span>
                                        <StatusBadge value={o.status === 'cancelled' ? 'cancelled' : o.payment_status} />
                                        <span className="w-24 text-right text-sm font-semibold tabular-nums">{formatMoney(o.total)}</span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Overview', href: dashboard() }],
};
