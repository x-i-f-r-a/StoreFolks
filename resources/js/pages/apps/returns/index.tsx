import { Head, router, useForm } from '@inertiajs/react';
import { Check, PackageCheck, Undo2, X } from 'lucide-react';
import { useState } from 'react';

import { EmptyState } from '@/components/admin/empty-state';
import { ListCard, ListToolbar } from '@/components/admin/list';
import { Modal } from '@/components/admin/modal';
import { PageContainer, PageHeader } from '@/components/admin/page-header';
import { Pagination } from '@/components/admin/pagination';
import type { Paginated } from '@/components/admin/pagination';
import { FilterTabs, SearchBox } from '@/components/admin/search-filters';
import { StatusBadge } from '@/components/admin/status-badge';
import type { StatusTone } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { formatDate } from '@/lib/format';

type Status = 'requested' | 'approved' | 'rejected' | 'received' | 'completed' | 'cancelled';
type Row = {
    id: number;
    kind: 'refund' | 'replacement';
    status: Status;
    reason: string;
    details: string | null;
    note: string | null;
    ref: string | null;
    date: string;
    order: { id: number; number: number; email: string | null; paid: boolean };
    items: { title: string; quantity: number }[];
    amount: number | null;
    refundable: number;
};

type Props = { requests: Paginated<Row>; counts: Record<string, number>; filters: { status: string | null; q: string } };

const badge: Record<Status, [string, StatusTone]> = {
    requested: ['To review', 'warning'],
    approved: ['Approved, waiting for items', 'info'],
    received: ['Items received', 'info'],
    completed: ['Done', 'success'],
    rejected: ['Declined', 'neutral'],
    cancelled: ['Withdrawn', 'neutral'],
};

const rupees = (paise: number) => `₹${(paise / 100).toLocaleString('en-IN', { maximumFractionDigits: 2 })}`;
const url = (id: number, action: string) => `/returns/${id}/${action}`;

function Decide({ row, approve, onClose }: { row: Row; approve: boolean; onClose: () => void }) {
    const form = useForm({ approve, note: '' });

    return (
        <Modal
            open
            onOpenChange={(o) => !o && onClose()}
            kind={approve ? 'form' : 'danger'}
            title={approve ? `Approve request #${row.id}` : `Decline request #${row.id}`}
            description={approve ? 'The customer is emailed. Tell them where to send the items.' : 'The customer is emailed. Tell them why.'}
            onSubmit={(e) => {
                e.preventDefault();
                form.patch(url(row.id, 'decide'), { preserveScroll: true, onSuccess: onClose });
            }}
            submit={{ label: approve ? 'Approve' : 'Decline', processing: form.processing }}
        >
            <Textarea aria-label="Note to the customer" rows={4} maxLength={500} placeholder={approve ? 'Return address and how to pack it' : 'Reason'} value={form.data.note} onChange={(e) => form.setData('note', e.target.value)} autoFocus />
            {(form.errors as Record<string, string>).status && <p className="text-sm text-destructive">{(form.errors as Record<string, string>).status}</p>}
        </Modal>
    );
}

function Complete({ row, onClose }: { row: Row; onClose: () => void }) {
    const refund = row.kind === 'refund';
    const form = useForm({ restock: true, amount: (row.amount ?? 0) / 100, ref: '' });

    return (
        <Modal
            open
            onOpenChange={(o) => !o && onClose()}
            title={refund ? `Refund for request #${row.id}` : `Close request #${row.id}`}
            description={
                refund
                    ? row.order.paid
                        ? 'The money goes back through the payment the customer used.'
                        : 'This order is not paid yet, so there is nothing to refund online. Record cash refunds from the order page.'
                    : 'Note how the replacement is going out. The customer is emailed.'
            }
            onSubmit={(e) => {
                e.preventDefault();
                form.transform((d) => ({ ...d, amount: refund ? Math.round(Number(d.amount) * 100) : undefined }));
                form.patch(url(row.id, 'complete'), { preserveScroll: true, onSuccess: onClose });
            }}
            submit={{ label: refund ? 'Send refund' : 'Close request', processing: form.processing }}
        >
            {refund ? (
                <>
                    <label className="grid gap-1.5 text-sm font-medium">
                        Amount to refund (up to {rupees(row.refundable)})
                        <Input type="number" min={0.01} step={0.01} max={row.refundable / 100} value={form.data.amount} onChange={(e) => form.setData('amount', Number(e.target.value))} />
                    </label>
                    {form.errors.amount && <p className="text-sm text-destructive">{form.errors.amount}</p>}
                    <label className="flex cursor-pointer items-center gap-2 text-sm">
                        <Checkbox checked={form.data.restock} onCheckedChange={(c) => form.setData('restock', !!c)} /> Put the items back in stock
                    </label>
                </>
            ) : (
                <label className="grid gap-1.5 text-sm font-medium">
                    Tracking number or order for the replacement (optional)
                    <Input maxLength={120} value={form.data.ref} onChange={(e) => form.setData('ref', e.target.value)} />
                </label>
            )}
            {(form.errors as Record<string, string>).status && <p className="text-sm text-destructive">{(form.errors as Record<string, string>).status}</p>}
        </Modal>
    );
}

export default function Returns({ requests, counts, filters }: Props) {
    const [dialog, setDialog] = useState<{ row: Row; kind: 'approve' | 'decline' | 'complete' } | null>(null);
    const close = () => setDialog(null);

    return (
        <>
            <Head title="Returns" />
            <PageContainer>
                <PageHeader title="Returns" description="Requests for a refund or a replacement. Approve them, mark the items received, then refund or replace." />

                <ListCard>
                    <ListToolbar>
                        <FilterTabs
                            param="status"
                            current={filters.status}
                            extra={{ q: filters.q }}
                            tabs={[
                                { value: null, label: 'All', count: counts.all },
                                { value: 'requested', label: 'To review', count: counts.requested },
                                { value: 'approved', label: 'Waiting for items', count: counts.approved },
                                { value: 'received', label: 'Received', count: counts.received },
                                { value: 'completed', label: 'Done', count: counts.completed },
                                { value: 'rejected', label: 'Declined', count: counts.rejected },
                            ]}
                        />
                        <div className="flex flex-1 sm:justify-end">
                            <SearchBox value={filters.q} extra={{ status: filters.status }} placeholder="Order number or email" />
                        </div>
                    </ListToolbar>

                    {requests.data.length === 0 ? (
                        <EmptyState
                            icon={Undo2}
                            title={filters.status || filters.q ? 'No requests match' : 'No return requests yet'}
                            description={filters.status || filters.q ? 'Try a different filter.' : 'Customers see a "Return or replace items" link on their order page once it ships. Their requests will appear here.'}
                        />
                    ) : (
                        <ul>
                            {requests.data.map((r) => (
                                <li key={r.id} className="flex flex-col gap-3 border-b px-4 py-4 last:border-b-0 sm:flex-row">
                                    <div className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                                            <a href={`/orders/${r.order.id}`} className="font-semibold hover:underline">
                                                Order #{r.order.number}
                                            </a>
                                            <StatusBadge value={`return_${r.status}`} label={badge[r.status][0]} tone={badge[r.status][1]} />
                                            <span className="text-xs font-medium text-muted-foreground">{r.kind === 'refund' ? 'Wants a refund' : 'Wants a replacement'}</span>
                                        </div>
                                        <p className="mt-1.5 text-sm">{r.items.map((i) => `${i.quantity} x ${i.title}`).join(', ')}</p>
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            {r.reason}
                                            {r.details && `: ${r.details}`}
                                        </p>
                                        <p className="mt-2 text-xs text-muted-foreground">
                                            {r.order.email} · {formatDate(r.date)}
                                            {r.amount !== null && ` · Refund value ${rupees(r.amount)}`}
                                            {r.ref && ` · Replacement ${r.ref}`}
                                        </p>
                                        {r.note && <p className="mt-2 rounded-lg bg-muted/60 p-3 text-sm">Your note: {r.note}</p>}
                                    </div>
                                    <div className="flex shrink-0 flex-wrap items-start gap-1.5">
                                        {r.status === 'requested' && (
                                            <>
                                                <Button size="sm" onClick={() => setDialog({ row: r, kind: 'approve' })}>
                                                    <Check /> Approve
                                                </Button>
                                                <Button size="sm" variant="outline" onClick={() => setDialog({ row: r, kind: 'decline' })}>
                                                    <X /> Decline
                                                </Button>
                                            </>
                                        )}
                                        {r.status === 'approved' && (
                                            <>
                                                <Button size="sm" onClick={() => router.patch(url(r.id, 'received'), {}, { preserveScroll: true })}>
                                                    <PackageCheck /> Items received
                                                </Button>
                                                <Button size="sm" variant="outline" onClick={() => setDialog({ row: r, kind: 'complete' })}>
                                                    Skip to {r.kind === 'refund' ? 'refund' : 'replacement'}
                                                </Button>
                                            </>
                                        )}
                                        {r.status === 'received' && (
                                            <Button size="sm" onClick={() => setDialog({ row: r, kind: 'complete' })}>
                                                {r.kind === 'refund' ? 'Refund' : 'Send replacement'}
                                            </Button>
                                        )}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </ListCard>
                <Pagination page={requests} />
            </PageContainer>

            {dialog?.kind === 'complete' ? <Complete row={dialog.row} onClose={close} /> : dialog ? <Decide row={dialog.row} approve={dialog.kind === 'approve'} onClose={close} /> : null}
        </>
    );
}
