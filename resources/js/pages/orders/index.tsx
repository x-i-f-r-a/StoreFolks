import { Head, Link } from '@inertiajs/react';
import { Eye, FileText, Plus, ReceiptText } from 'lucide-react';

import { EmptyState } from '@/components/admin/empty-state';
import { ListCard, ListHead, ListRow, ListToolbar } from '@/components/admin/list';
import { PageContainer, PageHeader } from '@/components/admin/page-header';
import { Pagination } from '@/components/admin/pagination';
import type { Paginated } from '@/components/admin/pagination';
import { RowMenu } from '@/components/admin/row-menu';
import { FilterTabs, SearchBox } from '@/components/admin/search-filters';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { formatDate, formatMoney } from '@/lib/format';
import { create, invoice, show } from '@/routes/orders';
import { importExport } from '@/routes/settings';

type Row = {
    id: number;
    number: number;
    email: string | null;
    status: string;
    payment_status: string;
    fulfillment_status: string;
    payment_method: string;
    total: number;
    items_count: number | null;
    placed_at: string;
    customer: { first_name: string; last_name: string | null } | null;
};

const COLUMNS = '5rem minmax(0,1fr) 9rem 8.5rem 6.5rem 2rem';

export default function OrdersIndex({
    orders,
    filters,
}: {
    orders: Paginated<Row>;
    filters: { q: string | null; view: string | null };
}) {
    const customerName = (o: Row) =>
        o.customer ? `${o.customer.first_name} ${o.customer.last_name ?? ''}`.trim() : (o.email ?? 'Guest');
    const filtered = !!(filters.q || filters.view);

    return (
        <>
            <Head title="Orders" />
            <PageContainer>
                <PageHeader
                    title="Orders"
                    description="Everything customers have bought, newest first."
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <Link href={importExport()}>Import / export</Link>
                            </Button>
                            <Button asChild>
                                <Link href={create()}>
                                    <Plus /> Create order
                                </Link>
                            </Button>
                        </>
                    }
                />

                <ListCard>
                    <ListToolbar>
                        <FilterTabs
                            param="view"
                            current={filters.view}
                            extra={{ q: filters.q }}
                            tabs={[
                                { value: null, label: 'All' },
                                { value: 'unfulfilled', label: 'To ship' },
                                { value: 'unpaid', label: 'Unpaid' },
                                { value: 'open', label: 'Open' },
                                { value: 'closed', label: 'Closed' },
                                { value: 'cancelled', label: 'Cancelled' },
                            ]}
                        />
                        <div className="sm:ml-auto sm:w-72">
                            <SearchBox value={filters.q} extra={{ view: filters.view }} placeholder="Order #, name, email or phone" />
                        </div>
                    </ListToolbar>

                    {orders.data.length === 0 ? (
                        <EmptyState
                            icon={ReceiptText}
                            title={filtered ? 'No orders match' : 'No orders yet'}
                            description={
                                filtered
                                    ? 'Try a different search or filter.'
                                    : 'Orders from your store appear here as soon as someone buys. You can also create one yourself.'
                            }
                            action={
                                !filtered ? (
                                    <Button asChild>
                                        <Link href={create()}>
                                            <Plus /> Create order
                                        </Link>
                                    </Button>
                                ) : undefined
                            }
                        />
                    ) : (
                        <div role="group" aria-label="Orders">
                            <ListHead columns={COLUMNS} labels={['Order', 'Customer', 'Payment', 'Delivery', 'Total', '']} aligns={['left', 'left', 'left', 'left', 'right', 'left']} />
                            {orders.data.map((o) => (
                                <ListRow key={o.id} columns={COLUMNS} href={show(o.id).url}>
                                    <span className="font-semibold tabular-nums">#{o.number}</span>
                                    <span className="min-w-0 flex-1 md:flex-none">
                                        <span className="block truncate text-sm font-medium">{customerName(o)}</span>
                                        <span className="block text-xs text-muted-foreground">
                                            {formatDate(o.placed_at, true)} · {o.items_count ?? 0} item{o.items_count === 1 ? '' : 's'}
                                            {o.payment_method === 'cod' && ' · COD'}
                                        </span>
                                    </span>
                                    <span>
                                        <StatusBadge value={o.status === 'cancelled' ? 'cancelled' : o.payment_status} />
                                    </span>
                                    <span>{o.status !== 'cancelled' && <StatusBadge value={o.fulfillment_status} />}</span>
                                    <span className="ml-auto text-sm font-semibold tabular-nums md:ml-0 md:text-right">{formatMoney(o.total)}</span>
                                    {/* The row is a link; the menu must not trigger it. */}
                                    <span className="hidden md:block" onClick={(e) => e.preventDefault()}>
                                        <RowMenu
                                            label={`Order #${o.number}`}
                                            actions={[
                                                { label: 'View order', icon: Eye, href: show(o.id).url },
                                                { label: 'Print invoice', icon: FileText, href: invoice(o.id).url },
                                            ]}
                                        />
                                    </span>
                                </ListRow>
                            ))}
                        </div>
                    )}
                </ListCard>
                <Pagination page={orders} />
            </PageContainer>
        </>
    );
}

OrdersIndex.layout = { breadcrumbs: [{ title: 'Orders', href: '/orders' }] };
