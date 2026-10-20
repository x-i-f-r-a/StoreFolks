import { Head } from '@inertiajs/react';

import { Ledger } from '@/components/admin/ledger';
import type { LedgerMember, LedgerRecent } from '@/components/admin/ledger';
import { PageContainer, PageHeader } from '@/components/admin/page-header';
import type { Paginated } from '@/components/admin/pagination';

type Props = {
    members: Paginated<{ id: number; name: string; email: string | null; coins: number }>;
    filters: { q: string | null };
    totals: { outstanding: number; members: number; earned: number; spent: number };
    recent: { id: number; customer: string | null; points: number; note: string | null; date: string }[];
};

const coins = (n: number) => `${new Intl.NumberFormat('en-IN').format(n)} coins`;

export default function Rewards({ members, filters, totals, recent }: Props) {
    return (
        <>
            <Head title="Reward coins" />
            <PageContainer>
                <PageHeader title="Reward coins" description="Shoppers earn coins on paid orders and spend them as money off. Change the rates in the app's settings." />
                <Ledger
                    totals={[
                        { label: 'Coins shoppers hold', value: new Intl.NumberFormat('en-IN').format(totals.outstanding) },
                        { label: 'Shoppers with coins', value: String(totals.members) },
                        { label: 'Coins given out', value: new Intl.NumberFormat('en-IN').format(totals.earned) },
                        { label: 'Coins spent', value: new Intl.NumberFormat('en-IN').format(totals.spent) },
                    ]}
                    members={{ ...members, data: members.data.map<LedgerMember>((m) => ({ id: m.id, name: m.name, email: m.email, amount: m.coins })) }}
                    recent={recent.map<LedgerRecent>((r) => ({ id: r.id, customer: r.customer, amount: r.points, note: r.note, date: r.date }))}
                    q={filters.q}
                    format={coins}
                    adjustUrl="/rewards/adjust"
                    unit="coins"
                />
            </PageContainer>
        </>
    );
}

Rewards.layout = { breadcrumbs: [{ title: 'Reward coins', href: '/rewards' }] };
