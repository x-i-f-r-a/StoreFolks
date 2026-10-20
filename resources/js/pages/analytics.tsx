import { Head } from '@inertiajs/react';
import { BarChart3, ShoppingCart } from 'lucide-react';

import { AreaChart } from '@/components/admin/area-chart';
import { EmptyState } from '@/components/admin/empty-state';
import { PageContainer, PageHeader, Section } from '@/components/admin/page-header';
import { FilterTabs } from '@/components/admin/search-filters';
import { formatMoney, formatMoneyWhole } from '@/lib/format';

type Props = {
    days: number;
    summary: {
        sales: number;
        orders: number;
        average_order_value: number;
        customers: number;
        series: { date: string; sales: number; orders: number }[];
    };
    topProducts: { title: string; quantity: number; revenue: number }[];
    paymentMethods: Record<string, number>;
    carts: {
        started: number;
        checkout: number;
        converted: number;
        abandoned: number;
        abandoned_value: number;
        recovered: number;
        top_added: { title: string; quantity: number }[];
        top_abandoned: { title: string; quantity: number }[];
    };
};

const methodLabel: Record<string, string> = { cod: 'Cash on delivery', manual: 'Manual', razorpay: 'Razorpay', cashfree: 'Cashfree' };

export default function Analytics({ days, summary, topProducts, paymentMethods, carts }: Props) {
    const totalOrders = Object.values(paymentMethods).reduce((a, b) => a + b, 0);
    const ranges = [7, 30, 90];

    return (
        <>
            <Head title="Reports" />
            <PageContainer>
                <PageHeader
                    title="Reports"
                    description="Cancelled orders are excluded and refunds are subtracted from sales."
                    actions={<FilterTabs param="days" current={String(days)} tabs={ranges.map((r) => ({ value: String(r), label: `${r} days` }))} />}
                />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    {[
                        ['Net sales', formatMoneyWhole(summary.sales)],
                        ['Orders', String(summary.orders)],
                        ['Average order value', formatMoneyWhole(summary.average_order_value)],
                        ['New customers', String(summary.customers)],
                    ].map(([label, value]) => (
                        <div key={label} className="rounded-xl bg-card p-4 shadow-card">
                            <p className="text-xs font-medium text-muted-foreground">{label}</p>
                            <p className="mt-2 font-display text-2xl font-semibold tracking-tight tabular-nums">{value}</p>
                        </div>
                    ))}
                </div>

                <Section title="Sales over time">
                    {summary.orders === 0 ? <EmptyState icon={BarChart3} title="No sales in this period" description="Once orders come in, your sales chart shows up here." /> : <AreaChart series={summary.series} />}
                </Section>

                <Section title="Carts and checkout">
                    {carts.started === 0 ? (
                        <EmptyState compact icon={ShoppingCart} title="No carts yet" description="Carts are counted from the moment someone adds a product on your store." />
                    ) : (
                        <div className="space-y-6">
                            <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                                {[
                                    ['Carts started', String(carts.started), 'Someone added a product'],
                                    ['Reached checkout', String(carts.checkout), `${Math.round((carts.checkout / carts.started) * 100)}% of carts`],
                                    ['Became orders', String(carts.converted), `${Math.round((carts.converted / carts.started) * 100)}% of carts`],
                                    ['Abandoned', String(carts.abandoned), `${formatMoneyWhole(carts.abandoned_value)} left behind`],
                                ].map(([label, value, hint]) => (
                                    <div key={label} className="rounded-lg bg-muted/50 p-3">
                                        <p className="text-xs font-medium text-muted-foreground">{label}</p>
                                        <p className="mt-1 font-display text-xl font-semibold tabular-nums">{value}</p>
                                        <p className="mt-0.5 text-xs text-muted-foreground">{hint}</p>
                                    </div>
                                ))}
                            </div>
                            <div className="grid gap-6 md:grid-cols-2">
                                {[
                                    ['Most added to carts', carts.top_added],
                                    ['Most left behind', carts.top_abandoned],
                                ].map(([title, rows]) => (
                                    <div key={title as string}>
                                        <h3 className="mb-2 text-sm font-semibold">{title as string}</h3>
                                        {(rows as Props['carts']['top_added']).length === 0 ? (
                                            <p className="text-sm text-muted-foreground">Nothing yet.</p>
                                        ) : (
                                            <ul className="space-y-2">
                                                {(rows as Props['carts']['top_added']).map((r) => (
                                                    <li key={r.title} className="flex justify-between gap-3 text-sm">
                                                        <span className="min-w-0 truncate">{r.title}</span>
                                                        <span className="text-muted-foreground tabular-nums">{r.quantity} units</span>
                                                    </li>
                                                ))}
                                            </ul>
                                        )}
                                    </div>
                                ))}
                            </div>
                            {carts.recovered > 0 && (
                                <p className="text-sm text-muted-foreground">
                                    {carts.recovered} order{carts.recovered === 1 ? ' was' : 's were'} won back with a recovery link.
                                </p>
                            )}
                        </div>
                    )}
                </Section>

                <div className="grid gap-6 md:grid-cols-2">
                    <Section title="Top products">
                        {topProducts.length === 0 ? (
                            <EmptyState compact icon={BarChart3} title="No product sales yet" />
                        ) : (
                            <ol className="space-y-3">
                                {topProducts.map((p, i) => (
                                    <li key={p.title} className="flex items-center gap-3 text-sm">
                                        <span className="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-soft text-xs font-semibold text-brand">{i + 1}</span>
                                        <span className="min-w-0 flex-1 truncate font-medium">{p.title}</span>
                                        <span className="text-xs text-muted-foreground">{p.quantity} sold</span>
                                        <span className="w-24 text-right font-semibold tabular-nums">{formatMoney(p.revenue)}</span>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </Section>

                    <Section title="Payment methods">
                        {totalOrders === 0 ? (
                            <EmptyState compact icon={BarChart3} title="No orders yet" />
                        ) : (
                            <ul className="space-y-3">
                                {Object.entries(paymentMethods).map(([m, c]) => (
                                    <li key={m} className="text-sm">
                                        <div className="mb-1 flex justify-between">
                                            <span className="font-medium">{methodLabel[m] ?? m}</span>
                                            <span className="text-muted-foreground">
                                                {c} · {Math.round((c / totalOrders) * 100)}%
                                            </span>
                                        </div>
                                        <div className="h-2 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                                            <div className="h-full rounded-full bg-brand" style={{ width: `${(c / totalOrders) * 100}%` }} />
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Section>
                </div>
            </PageContainer>
        </>
    );
}

Analytics.layout = { breadcrumbs: [{ title: 'Reports', href: '/analytics' }] };
