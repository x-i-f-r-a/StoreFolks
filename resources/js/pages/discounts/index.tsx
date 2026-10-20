import { Head, Link } from '@inertiajs/react';
import { Plus, Tag } from 'lucide-react';

import { EmptyState } from '@/components/admin/empty-state';
import { ListCard, ListHead, ListRow } from '@/components/admin/list';
import { PageContainer, PageHeader } from '@/components/admin/page-header';
import { Pagination } from '@/components/admin/pagination';
import type { Paginated } from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import type { StatusTone } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { formatDate, formatMoney } from '@/lib/format';
import { create, edit } from '@/routes/discounts';

type Row = {
    id: number;
    code: string;
    type: 'percentage' | 'fixed' | 'free_shipping';
    value: number;
    is_active: boolean;
    used_count: number;
    usage_limit: number | null;
    starts_at: string | null;
    ends_at: string | null;
};

const COLUMNS = 'minmax(0,1fr) 9rem 10rem 7.5rem';

const describe = (d: Row) => (d.type === 'percentage' ? `${d.value}% off` : d.type === 'fixed' ? `${formatMoney(d.value)} off` : 'Free shipping');

function state(d: Row): [string, StatusTone] {
    const now = Date.now();

    if (!d.is_active) {
        return ['Disabled', 'neutral'];
    }

    if (d.ends_at && new Date(d.ends_at).getTime() < now) {
        return ['Expired', 'danger'];
    }

    if (d.starts_at && new Date(d.starts_at).getTime() > now) {
        return ['Scheduled', 'info'];
    }

    if (d.usage_limit && d.used_count >= d.usage_limit) {
        return ['Used up', 'warning'];
    }

    return ['Active', 'success'];
}

export default function DiscountsIndex({ discounts }: { discounts: Paginated<Row> }) {
    return (
        <>
            <Head title="Discounts" />
            <PageContainer>
                <PageHeader
                    title="Discounts"
                    description="Coupon codes customers can apply at checkout."
                    actions={
                        <Button asChild>
                            <Link href={create()}>
                                <Plus /> Create discount
                            </Link>
                        </Button>
                    }
                />
                <ListCard>
                    {discounts.data.length === 0 ? (
                        <EmptyState
                            icon={Tag}
                            title="Create your first discount"
                            description="Offer a percentage, a flat amount, or free shipping with a code."
                            action={
                                <Button asChild>
                                    <Link href={create()}>
                                        <Plus /> Create discount
                                    </Link>
                                </Button>
                            }
                        />
                    ) : (
                        <div role="group" aria-label="Discounts">
                            <ListHead columns={COLUMNS} labels={['Code', 'Offer', 'Used', 'Status']} />
                            {discounts.data.map((d) => {
                                const [label, tone] = state(d);
                                const pct = d.usage_limit ? Math.min(100, (d.used_count / d.usage_limit) * 100) : 0;

                                return (
                                    <ListRow key={d.id} columns={COLUMNS} href={edit(d.id).url}>
                                        <span className="min-w-0">
                                            <span className="inline-block rounded-md bg-muted px-2 py-0.5 font-mono text-sm font-semibold tracking-wide">{d.code}</span>
                                            {d.ends_at && <span className="ml-2 text-xs text-muted-foreground">ends {formatDate(d.ends_at)}</span>}
                                        </span>
                                        <span className="text-sm font-medium">{describe(d)}</span>
                                        <span className="text-sm">
                                            <span className="tabular-nums">
                                                {d.used_count}
                                                {d.usage_limit ? ` of ${d.usage_limit}` : ''}
                                            </span>
                                            {d.usage_limit ? (
                                                <span className="mt-1 block h-1 w-24 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                                                    <span className="block h-full rounded-full bg-brand" style={{ width: `${pct}%` }} />
                                                </span>
                                            ) : null}
                                        </span>
                                        <span>
                                            <StatusBadge value={label} tone={tone} />
                                        </span>
                                    </ListRow>
                                );
                            })}
                        </div>
                    )}
                </ListCard>
                <Pagination page={discounts} />
            </PageContainer>
        </>
    );
}

DiscountsIndex.layout = { breadcrumbs: [{ title: 'Discounts', href: '/discounts' }] };
