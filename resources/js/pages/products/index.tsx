import { Head, Link, router } from '@inertiajs/react';
import { Archive, ImageIcon, Package, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';

import { useConfirm } from '@/components/admin/confirm';
import { EmptyState } from '@/components/admin/empty-state';
import { ListCard, ListHead, ListRow, ListToolbar, Thumb } from '@/components/admin/list';
import { PageContainer, PageHeader } from '@/components/admin/page-header';
import { Pagination } from '@/components/admin/pagination';
import type { Paginated } from '@/components/admin/pagination';
import { RowMenu } from '@/components/admin/row-menu';
import { FilterTabs, SearchBox } from '@/components/admin/search-filters';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { formatMoney } from '@/lib/format';
import { install as installSample } from '@/routes/online-store/sample';
import { bulk, create, destroy, edit } from '@/routes/products';
import { importExport } from '@/routes/settings';

type Row = {
    id: number;
    title: string;
    status: string;
    vendor: string | null;
    product_type: string | null;
    variants_count: number;
    inventory_total: number | null;
    price_min: number | null;
    price_max: number | null;
    featured_image: { url: string } | null;
};

type Props = {
    products: Paginated<Row>;
    filters: { q: string | null; status: string | null };
    counts: { all: number; active: number; draft: number; archived: number };
};

const COLUMNS = '1.5rem minmax(0,1fr) 7rem 8rem 9rem 2rem';

function price(p: Row) {
    if (p.price_min === null) {
        return '-';
    }

    return p.price_min === p.price_max ? formatMoney(p.price_min) : `${formatMoney(p.price_min)} - ${formatMoney(p.price_max)}`;
}

export default function ProductsIndex({ products, filters, counts }: Props) {
    const confirm = useConfirm();
    const [selected, setSelected] = useState<number[]>([]);
    const rows = products.data;
    const allSelected = rows.length > 0 && selected.length === rows.length;
    const filtered = !!(filters.q || filters.status);

    const toggle = (id: number) => setSelected((s) => (s.includes(id) ? s.filter((x) => x !== id) : [...s, id]));

    const runBulk = async (action: string) => {
        if (action === 'delete' && !(await confirm({ title: `Delete ${selected.length} product${selected.length === 1 ? '' : 's'}?`, description: 'This cannot be undone.', destructive: true }))) {
            return;
        }

        router.post(bulk.url(), { ids: selected, action }, { onSuccess: () => setSelected([]) });
    };

    const removeOne = async (p: Row) => {
        if (await confirm({ title: `Delete "${p.title}"?`, description: 'The product and its photos are removed. Past orders keep their copy.', destructive: true })) {
            router.delete(destroy(p.id).url, { preserveScroll: true });
        }
    };

    const stock = (p: Row) => {
        if (p.inventory_total === null) {
            return <span className="text-muted-foreground">Not tracked</span>;
        }

        return p.inventory_total <= 0 ? <StatusBadge value="out" label="Out of stock" tone="danger" /> : <span className="tabular-nums">{p.inventory_total} in stock</span>;
    };

    return (
        <>
            <Head title="Products" />
            <PageContainer>
                <PageHeader
                    title="Products"
                    description="What you sell. Add photos, prices and stock, then publish."
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <Link href={importExport()}>Import / export</Link>
                            </Button>
                            <Button asChild>
                                <Link href={create()}>
                                    <Plus /> Add product
                                </Link>
                            </Button>
                        </>
                    }
                />

                <ListCard>
                    <ListToolbar>
                        <FilterTabs
                            param="status"
                            current={filters.status}
                            extra={{ q: filters.q }}
                            tabs={[
                                { value: null, label: 'All', count: counts.all },
                                { value: 'active', label: 'Active', count: counts.active },
                                { value: 'draft', label: 'Draft', count: counts.draft },
                                { value: 'archived', label: 'Archived', count: counts.archived },
                            ]}
                        />
                        <div className="sm:ml-auto sm:w-72">
                            <SearchBox value={filters.q} extra={{ status: filters.status }} placeholder="Title, vendor or SKU" />
                        </div>
                    </ListToolbar>

                    {selected.length > 0 && (
                        <div className="flex flex-wrap items-center gap-2 border-b bg-brand-soft px-4 py-2 text-sm" role="region" aria-label="Bulk actions">
                            <span className="font-semibold">{selected.length} selected</span>
                            <Button size="sm" variant="outline" onClick={() => runBulk('active')}>
                                Set active
                            </Button>
                            <Button size="sm" variant="outline" onClick={() => runBulk('draft')}>
                                Set draft
                            </Button>
                            <Button size="sm" variant="outline" onClick={() => runBulk('archived')}>
                                Archive
                            </Button>
                            <Button size="sm" variant="destructive" onClick={() => runBulk('delete')}>
                                Delete
                            </Button>
                            <Button size="sm" variant="ghost" className="ml-auto" onClick={() => setSelected([])}>
                                Clear
                            </Button>
                        </div>
                    )}

                    {rows.length === 0 ? (
                        <EmptyState
                            icon={Package}
                            title={filtered ? 'No products match' : 'Add your first product'}
                            description={filtered ? 'Try a different search or filter.' : 'Upload photos, set a price and start selling.'}
                            action={
                                !filtered ? (
                                    <div className="flex flex-wrap justify-center gap-2">
                                        <Button asChild>
                                            <Link href={create()}>
                                                <Plus /> Add product
                                            </Link>
                                        </Button>
                                        <Button variant="outline" onClick={() => router.post(installSample().url)}>
                                            Add sample products
                                        </Button>
                                    </div>
                                ) : undefined
                            }
                        />
                    ) : (
                        <div role="group" aria-label="Products">
                            <div className="hidden md:block">
                                <ListHead
                                    columns={COLUMNS}
                                    labels={[
                                        <Checkbox key="all" checked={allSelected} onCheckedChange={(c) => setSelected(c ? rows.map((r) => r.id) : [])} aria-label="Select all products" />,
                                        'Product',
                                        'Status',
                                        'Stock',
                                        'Price',
                                        '',
                                    ]}
                                    aligns={['left', 'left', 'left', 'left', 'right', 'left']}
                                />
                            </div>
                            {rows.map((p) => (
                                <ListRow key={p.id} columns={COLUMNS} selected={selected.includes(p.id)}>
                                    <Checkbox checked={selected.includes(p.id)} onCheckedChange={() => toggle(p.id)} aria-label={`Select ${p.title}`} />
                                    <Link href={edit(p.id)} className="flex min-w-0 flex-1 items-center gap-3 outline-none focus-visible:underline md:flex-none">
                                        <Thumb src={p.featured_image?.url} fallback={<ImageIcon className="size-4" />} />
                                        <span className="min-w-0">
                                            <span className="block truncate font-semibold">{p.title}</span>
                                            <span className="block truncate text-xs text-muted-foreground">
                                                {[p.product_type, p.vendor].filter(Boolean).join(' · ') || `${p.variants_count} variant${p.variants_count === 1 ? '' : 's'}`}
                                            </span>
                                        </span>
                                    </Link>
                                    <span>
                                        <StatusBadge value={p.status} />
                                    </span>
                                    <span className="text-sm">{stock(p)}</span>
                                    <span className="ml-auto text-sm font-medium tabular-nums md:ml-0 md:text-right">{price(p)}</span>
                                    <span className="hidden md:block">
                                        <RowMenu
                                            label={p.title}
                                            actions={[
                                                { label: 'Edit', icon: Pencil, href: edit(p.id).url },
                                                { label: 'Archive', icon: Archive, onSelect: () => router.post(bulk.url(), { ids: [p.id], action: 'archived' }, { preserveScroll: true }) },
                                                'separator',
                                                { label: 'Delete', icon: Trash2, destructive: true, onSelect: () => void removeOne(p) },
                                            ]}
                                        />
                                    </span>
                                </ListRow>
                            ))}
                        </div>
                    )}
                </ListCard>

                <Pagination page={products} />
            </PageContainer>
        </>
    );
}

ProductsIndex.layout = {
    breadcrumbs: [{ title: 'Products', href: '/products' }],
};
