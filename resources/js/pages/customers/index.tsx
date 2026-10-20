import { Head, Link } from '@inertiajs/react';
import { Plus, Users } from 'lucide-react';

import { EmptyState } from '@/components/admin/empty-state';
import { ListCard, ListHead, ListRow, ListToolbar } from '@/components/admin/list';
import { PageContainer, PageHeader } from '@/components/admin/page-header';
import { Pagination } from '@/components/admin/pagination';
import type { Paginated } from '@/components/admin/pagination';
import { SearchBox } from '@/components/admin/search-filters';
import { Button } from '@/components/ui/button';
import { formatMoneyWhole, initials } from '@/lib/format';
import { create, show } from '@/routes/customers';
import { importExport } from '@/routes/settings';

type Row = {
    id: number;
    full_name: string;
    email: string | null;
    phone: string | null;
    orders_count: number;
    total_spent: number;
    accepts_marketing: boolean;
};

const COLUMNS = 'minmax(0,1.2fr) minmax(0,1.2fr) 6rem 8rem';

export default function CustomersIndex({ customers, filters }: { customers: Paginated<Row>; filters: { q: string | null } }) {
    return (
        <>
            <Head title="Customers" />
            <PageContainer>
                <PageHeader
                    title="Customers"
                    description="The people who buy from you, with what they have spent."
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <Link href={importExport()}>Import / export</Link>
                            </Button>
                            <Button asChild>
                                <Link href={create()}>
                                    <Plus /> Add customer
                                </Link>
                            </Button>
                        </>
                    }
                />
                <ListCard>
                    <ListToolbar>
                        <div className="sm:w-80">
                            <SearchBox value={filters.q} placeholder="Name, email or phone" />
                        </div>
                    </ListToolbar>
                    {customers.data.length === 0 ? (
                        <EmptyState
                            icon={Users}
                            title={filters.q ? 'No customers match' : 'No customers yet'}
                            description={filters.q ? 'Try a different search.' : 'Customers appear here when they order or sign up, or you can add them yourself.'}
                        />
                    ) : (
                        <div role="group" aria-label="Customers">
                            <ListHead columns={COLUMNS} labels={['Customer', 'Contact', 'Orders', 'Spent']} aligns={['left', 'left', 'right', 'right']} />
                            {customers.data.map((c) => (
                                <ListRow key={c.id} columns={COLUMNS} href={show(c.id).url}>
                                    <span className="flex min-w-0 items-center gap-3">
                                        <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-ink text-xs font-semibold text-ink-foreground">{initials(c.full_name)}</span>
                                        <span className="min-w-0">
                                            <span className="block truncate font-semibold">{c.full_name}</span>
                                            {c.accepts_marketing && <span className="block text-xs text-muted-foreground">Subscribed</span>}
                                        </span>
                                    </span>
                                    <span className="min-w-0 truncate text-sm text-muted-foreground">{[c.email, c.phone].filter(Boolean).join(' · ') || 'No contact details'}</span>
                                    <span className="text-sm tabular-nums md:text-right">
                                        {c.orders_count} order{c.orders_count === 1 ? '' : 's'}
                                    </span>
                                    <span className="ml-auto text-sm font-semibold tabular-nums md:ml-0 md:text-right">{formatMoneyWhole(c.total_spent)}</span>
                                </ListRow>
                            ))}
                        </div>
                    )}
                </ListCard>
                <Pagination page={customers} />
            </PageContainer>
        </>
    );
}

CustomersIndex.layout = { breadcrumbs: [{ title: 'Customers', href: '/customers' }] };
