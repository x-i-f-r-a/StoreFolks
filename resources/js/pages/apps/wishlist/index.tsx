import { Head } from '@inertiajs/react';
import { Heart } from 'lucide-react';

import { EmptyState } from '@/components/admin/empty-state';
import { ListCard, ListHead, ListRow } from '@/components/admin/list';
import { PageContainer, PageHeader } from '@/components/admin/page-header';

type Props = {
    rows: { id: number; title: string; image: string | null; saves: number; people: number }[];
    totals: { saves: number; people: number };
};

const COLUMNS = 'minmax(0,2fr) 7rem 7rem';

export default function WishlistReport({ rows, totals }: Props) {
    return (
        <>
            <Head title="Wishlist" />
            <PageContainer>
                <PageHeader
                    title="Wishlist"
                    description={`${totals.saves} saved products from ${totals.people} ${totals.people === 1 ? 'shopper' : 'shoppers'}. Products people save but do not buy are good candidates for a discount or a restock email.`}
                />
                <ListCard>
                    {rows.length === 0 ? (
                        <EmptyState icon={Heart} title="Nothing saved yet" description="When shoppers tap the heart on a product, the most saved products show up here." />
                    ) : (
                        <div role="group" aria-label="Most saved products">
                            <ListHead columns={COLUMNS} labels={['Product', 'Saved', 'Shoppers']} aligns={['left', 'right', 'right']} />
                            {rows.map((r) => (
                                <ListRow key={r.id} columns={COLUMNS}>
                                    <span className="flex min-w-0 items-center gap-3">
                                        <span className="size-10 shrink-0 overflow-hidden rounded-md bg-muted">{r.image && <img src={r.image} alt="" className="size-full object-cover" />}</span>
                                        <span className="truncate font-semibold">{r.title}</span>
                                    </span>
                                    <span className="text-sm font-semibold tabular-nums md:text-right">{r.saves}</span>
                                    <span className="text-sm text-muted-foreground tabular-nums md:text-right">{r.people}</span>
                                </ListRow>
                            ))}
                        </div>
                    )}
                </ListCard>
            </PageContainer>
        </>
    );
}

WishlistReport.layout = { breadcrumbs: [{ title: 'Wishlist', href: '/wishlist-report' }] };
