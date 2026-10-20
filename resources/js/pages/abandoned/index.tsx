import { Head } from '@inertiajs/react';
import { Copy, MessageCircle, Send, ShoppingCart } from 'lucide-react';
import { useState } from 'react';

import { EmptyState } from '@/components/admin/empty-state';
import { ListCard, ListHead, ListRow, ListToolbar } from '@/components/admin/list';
import { PageContainer, PageHeader } from '@/components/admin/page-header';
import { Pagination } from '@/components/admin/pagination';
import type { Paginated } from '@/components/admin/pagination';
import { FilterTabs } from '@/components/admin/search-filters';
import { Button } from '@/components/ui/button';
import { formatMoney, formatMoneyWhole } from '@/lib/format';

type Item = { title: string; variant: string | null; image: string | null; qty: number; price: number };
type Row = {
    id: number;
    name: string | null;
    email: string | null;
    phone: string | null;
    items: Item[];
    item_count: number;
    subtotal: number;
    reached_checkout: boolean;
    last_activity_at: string;
    recovery_url: string;
};

const COLUMNS = 'minmax(0,1.1fr) minmax(0,1.6fr) 7rem 9rem 11rem';

const ago = (iso: string) => {
    const mins = Math.max(1, Math.round((Date.now() - new Date(iso).getTime()) / 60000));

    return mins < 60 ? `${mins} min ago` : mins < 1440 ? `${Math.round(mins / 60)} h ago` : `${Math.round(mins / 1440)} d ago`;
};

function Reach({ cart }: { cart: Row }) {
    const [copied, setCopied] = useState(false);
    const message = `Hi${cart.name ? ' ' + cart.name.split(' ')[0] : ''}, you left ${cart.item_count} item${cart.item_count === 1 ? '' : 's'} in your cart. Pick up where you left off: ${cart.recovery_url}`;

    return (
        <div className="flex flex-wrap justify-end gap-1.5">
            {cart.phone && (
                <Button asChild size="sm" variant="outline">
                    <a href={`https://wa.me/91${cart.phone}?text=${encodeURIComponent(message)}`} target="_blank" rel="noreferrer">
                        <MessageCircle /> WhatsApp
                    </a>
                </Button>
            )}
            {cart.email && (
                <Button asChild size="sm" variant="outline">
                    <a href={`mailto:${cart.email}?subject=${encodeURIComponent('You left something behind')}&body=${encodeURIComponent(message)}`}>
                        <Send /> Email
                    </a>
                </Button>
            )}
            <Button
                size="sm"
                variant="ghost"
                onClick={() => {
                    navigator.clipboard?.writeText(cart.recovery_url);
                    setCopied(true);
                    setTimeout(() => setCopied(false), 1500);
                }}
            >
                <Copy /> {copied ? 'Copied' : 'Copy link'}
            </Button>
        </div>
    );
}

export default function Abandoned({ carts, filters, totals }: { carts: Paginated<Row>; filters: { filter: string }; totals: { count: number; value: number } }) {
    return (
        <>
            <Head title="Abandoned checkouts" />
            <PageContainer>
                <PageHeader title="Abandoned checkouts" description={`Carts left for over an hour without an order. ${totals.count} waiting, worth ${formatMoneyWhole(totals.value)}.`} />
                <ListCard>
                    <ListToolbar>
                        <FilterTabs
                            param="filter"
                            current={filters.filter}
                            tabs={[
                                { value: 'all', label: 'All carts' },
                                { value: 'contact', label: 'We can reach them' },
                            ]}
                        />
                    </ListToolbar>
                    {carts.data.length === 0 ? (
                        <EmptyState
                            icon={ShoppingCart}
                            title="No abandoned checkouts"
                            description="When someone adds products to their cart and leaves, they show up here. If they typed their email or phone at checkout, you can message them with a link that restores their cart."
                        />
                    ) : (
                        <div role="group" aria-label="Abandoned checkouts">
                            <ListHead columns={COLUMNS} labels={['Shopper', 'Items', 'Value', 'Last seen', '']} aligns={['left', 'left', 'right', 'left', 'right']} />
                            {carts.data.map((c) => (
                                <ListRow key={c.id} columns={COLUMNS}>
                                    <span className="min-w-0">
                                        <span className="block truncate font-semibold">{c.name || c.email || c.phone || 'Anonymous visitor'}</span>
                                        <span className="block truncate text-xs text-muted-foreground">
                                            {c.name ? [c.email, c.phone].filter(Boolean).join(' · ') : c.email && c.phone ? c.phone : c.reached_checkout ? 'Reached checkout' : 'No contact details'}
                                        </span>
                                    </span>
                                    <span className="flex min-w-0 items-center gap-2">
                                        <span className="flex -space-x-2">
                                            {c.items.slice(0, 3).map((i, n) => (
                                                <span key={n} className="size-8 overflow-hidden rounded-md border-2 border-card bg-muted">
                                                    {i.image && <img src={i.image} alt="" className="size-full object-cover" />}
                                                </span>
                                            ))}
                                        </span>
                                        <span className="min-w-0 truncate text-sm">
                                            {c.items[0]?.title}
                                            {c.items.length > 1 ? ` +${c.items.length - 1} more` : ''}
                                        </span>
                                    </span>
                                    <span className="text-sm font-semibold tabular-nums md:text-right">{formatMoney(c.subtotal)}</span>
                                    <span className="text-sm text-muted-foreground">{ago(c.last_activity_at)}</span>
                                    {c.email || c.phone ? <Reach cart={c} /> : <span className="text-xs text-muted-foreground md:text-right">Cannot be reached</span>}
                                </ListRow>
                            ))}
                        </div>
                    )}
                </ListCard>
                <Pagination page={carts} />
            </PageContainer>
        </>
    );
}

Abandoned.layout = { breadcrumbs: [{ title: 'Abandoned checkouts', href: '/abandoned-checkouts' }] };
