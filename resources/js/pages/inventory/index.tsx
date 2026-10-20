import { Head, Link, router } from '@inertiajs/react';
import { Boxes, ImageIcon } from 'lucide-react';
import { useState } from 'react';

import { EmptyState } from '@/components/admin/empty-state';
import { ListCard, ListHead, ListRow, ListToolbar, Thumb } from '@/components/admin/list';
import { PageContainer, PageHeader } from '@/components/admin/page-header';
import { Pagination } from '@/components/admin/pagination';
import type { Paginated } from '@/components/admin/pagination';
import { FilterTabs, SearchBox } from '@/components/admin/search-filters';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { update } from '@/routes/inventory';
import { edit } from '@/routes/products';

type Row = {
    id: number;
    title: string;
    sku: string | null;
    inventory_quantity: number;
    product: { id: number; title: string; featured_image: { url: string } | null };
};

const COLUMNS = 'minmax(0,1fr) 7rem 11rem';

/** Type a new count and press Enter or Save. The change is logged on the server. */
function QuantityEditor({ row }: { row: Row }) {
    const [qty, setQty] = useState(String(row.inventory_quantity));
    const [saving, setSaving] = useState(false);
    const dirty = qty !== String(row.inventory_quantity) && qty !== '' && qty !== '-';

    const save = () => {
        setSaving(true);
        router.patch(update.url(row.id), { quantity: Number(qty), reason: 'correction' }, { preserveScroll: true, onFinish: () => setSaving(false) });
    };

    return (
        <div className="flex items-center gap-2">
            <Input
                type="number"
                inputMode="numeric"
                aria-label={`Quantity for ${row.product.title}`}
                className="w-24 tabular-nums"
                value={qty}
                onChange={(e) => setQty(e.target.value)}
                onKeyDown={(e) => e.key === 'Enter' && dirty && save()}
            />
            {dirty && (
                <Button size="sm" onClick={save} disabled={saving}>
                    Save
                </Button>
            )}
        </div>
    );
}

export default function InventoryIndex({
    variants,
    filters,
    threshold,
}: {
    variants: Paginated<Row>;
    filters: { q: string | null; stock: string | null };
    threshold: number;
}) {
    return (
        <>
            <Head title="Stock" />
            <PageContainer>
                <PageHeader title="Stock" description="Update stock for products you track. Every change is logged." />

                <ListCard>
                    <ListToolbar>
                        <FilterTabs
                            param="stock"
                            current={filters.stock}
                            extra={{ q: filters.q }}
                            tabs={[
                                { value: null, label: 'All' },
                                { value: 'low', label: `Low (${threshold} or fewer)` },
                                { value: 'out', label: 'Out of stock' },
                            ]}
                        />
                        <div className="sm:ml-auto sm:w-72">
                            <SearchBox value={filters.q} extra={{ stock: filters.stock }} placeholder="Product or SKU" />
                        </div>
                    </ListToolbar>

                    {variants.data.length === 0 ? (
                        <EmptyState icon={Boxes} title="No inventory to show" description="Products with Track quantity turned on appear here." />
                    ) : (
                        <div role="group" aria-label="Stock">
                            <ListHead columns={COLUMNS} labels={['Product', 'Level', 'On hand']} />
                            {variants.data.map((v) => (
                                <ListRow key={v.id} columns={COLUMNS}>
                                    <Link href={edit(v.product.id)} className="flex min-w-0 items-center gap-3 outline-none focus-visible:underline">
                                        <Thumb src={v.product.featured_image?.url} fallback={<ImageIcon className="size-4" />} />
                                        <span className="min-w-0">
                                            <span className="block truncate font-semibold">{v.product.title}</span>
                                            <span className="block truncate text-xs text-muted-foreground">
                                                {[v.title !== 'Default Title' ? v.title : null, v.sku ? `SKU ${v.sku}` : null].filter(Boolean).join(' · ') || 'Default'}
                                            </span>
                                        </span>
                                    </Link>
                                    <span>
                                        {v.inventory_quantity <= 0 ? (
                                            <StatusBadge value="out" label="Out of stock" tone="danger" />
                                        ) : v.inventory_quantity <= threshold ? (
                                            <StatusBadge value="low" label="Running low" tone="warning" />
                                        ) : (
                                            <StatusBadge value="in" label="In stock" tone="success" />
                                        )}
                                    </span>
                                    <QuantityEditor key={`${v.id}-${v.inventory_quantity}`} row={v} />
                                </ListRow>
                            ))}
                        </div>
                    )}
                </ListCard>
                <Pagination page={variants} />
            </PageContainer>
        </>
    );
}

InventoryIndex.layout = { breadcrumbs: [{ title: 'Stock', href: '/inventory' }] };
