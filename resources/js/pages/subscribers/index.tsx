import { Head, router } from '@inertiajs/react';
import { Download, Mail, Trash2 } from 'lucide-react';

import { EmptyState } from '@/components/admin/empty-state';
import { ListCard, ListHead, ListRow, ListToolbar } from '@/components/admin/list';
import { PageContainer, PageHeader } from '@/components/admin/page-header';
import { Pagination } from '@/components/admin/pagination';
import type { Paginated } from '@/components/admin/pagination';
import { SearchBox } from '@/components/admin/search-filters';
import { Button } from '@/components/ui/button';

type Row = { id: number; email: string; source: string; created_at: string };

const COLUMNS = 'minmax(0,2fr) 8rem 9rem 3rem';

export default function Subscribers({ subscribers, filters, total }: { subscribers: Paginated<Row>; filters: { q: string | null }; total: number }) {
    return (
        <>
            <Head title="Subscribers" />
            <PageContainer>
                <PageHeader
                    title="Subscribers"
                    description={`${total} ${total === 1 ? 'person has' : 'people have'} signed up to your newsletter from your store.`}
                    actions={
                        <Button asChild variant="outline">
                            <a href="/export/subscribers">
                                <Download /> Export CSV
                            </a>
                        </Button>
                    }
                />
                <ListCard>
                    <ListToolbar>
                        <div className="sm:w-80">
                            <SearchBox value={filters.q} placeholder="Search emails" />
                        </div>
                    </ListToolbar>
                    {subscribers.data.length === 0 ? (
                        <EmptyState icon={Mail} title={filters.q ? 'No subscribers match' : 'No subscribers yet'} description={filters.q ? 'Try a different search.' : 'Emails from the newsletter form on your store appear here.'} />
                    ) : (
                        <div role="group" aria-label="Subscribers">
                            <ListHead columns={COLUMNS} labels={['Email', 'Source', 'Joined', '']} />
                            {subscribers.data.map((s) => (
                                <ListRow key={s.id} columns={COLUMNS}>
                                    <span className="min-w-0 truncate font-medium">{s.email}</span>
                                    <span className="text-sm capitalize text-muted-foreground">{s.source}</span>
                                    <span className="text-sm text-muted-foreground">{new Date(s.created_at).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })}</span>
                                    <Button size="icon" variant="ghost" aria-label={`Remove ${s.email}`} onClick={() => confirm(`Remove ${s.email} from your list?`) && router.delete(`/subscribers/${s.id}`, { preserveScroll: true })}>
                                        <Trash2 />
                                    </Button>
                                </ListRow>
                            ))}
                        </div>
                    )}
                </ListCard>
                <Pagination page={subscribers} />
            </PageContainer>
        </>
    );
}

Subscribers.layout = { breadcrumbs: [{ title: 'Subscribers', href: '/subscribers' }] };
