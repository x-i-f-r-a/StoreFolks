import { Head } from '@inertiajs/react';

import { Ledger } from '@/components/admin/ledger';
import type { LedgerMember, LedgerRecent } from '@/components/admin/ledger';
import { PageContainer, PageHeader } from '@/components/admin/page-header';
import type { Paginated } from '@/components/admin/pagination';
import { formatMoney, formatMoneyWhole } from '@/lib/format';

type Props = {
    members: Paginated<{ id: number; name: string; email: string | null; credit: number }>;
    filters: { q: string | null };
    totals: { outstanding: number; members: number; given: number; spent: number };
    recent: { id: number; customer: string | null; amount: number; note: string | null; date: string }[];
};

export default function StoreCredit({ members, filters, totals, recent }: Props) {
    return (
        <>
            <Head title="Store credit" />
            <PageContainer>
                <PageHeader title="Store credit" description="Credit you give a customer. They see it in their account and spend it at the cart." />
                <Ledger
                    totals={[
                        { label: 'Credit customers hold', value: formatMoneyWhole(totals.outstanding) },
                        { label: 'Customers with credit', value: String(totals.members) },
                        { label: 'Credit given', value: formatMoneyWhole(totals.given) },
                        { label: 'Credit spent', value: formatMoneyWhole(totals.spent) },
                    ]}
                    members={{ ...members, data: members.data.map<LedgerMember>((m) => ({ id: m.id, name: m.name, email: m.email, amount: m.credit })) }}
                    recent={recent.map<LedgerRecent>((r) => ({ id: r.id, customer: r.customer, amount: r.amount, note: r.note, date: r.date }))}
                    q={filters.q}
                    format={formatMoney}
                    money
                    adjustUrl="/store-credit/adjust"
                    unit="store credit"
                />
            </PageContainer>
        </>
    );
}

StoreCredit.layout = { breadcrumbs: [{ title: 'Store credit', href: '/store-credit' }] };
