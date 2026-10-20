import { useForm } from '@inertiajs/react';
import { Coins } from 'lucide-react';

import { EmptyState } from '@/components/admin/empty-state';
import { Field } from '@/components/admin/field';
import { ListCard, ListHead, ListRow, ListToolbar } from '@/components/admin/list';
import { Section } from '@/components/admin/page-header';
import { Pagination } from '@/components/admin/pagination';
import type { Paginated } from '@/components/admin/pagination';
import { SearchBox } from '@/components/admin/search-filters';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { toPaise } from '@/lib/format';

export type LedgerMember = { id: number; name: string; email: string | null; amount: number };
export type LedgerRecent = { id: number; customer: string | null; amount: number; note: string | null; date: string };

/**
 * The merchant's view of a balance kept per shopper (reward coins, store credit): totals, who holds what, what happened lately
 * and a form to add or remove by hand. The two apps differ only in the unit, so they share this.
 */
export function Ledger({
    totals,
    members,
    recent,
    q,
    format,
    money,
    adjustUrl,
    unit,
}: {
    totals: { label: string; value: string }[];
    members: Paginated<LedgerMember>;
    recent: LedgerRecent[];
    q: string | null;
    format: (amount: number) => string;
    /** Amounts are typed in rupees and sent as paise, instead of whole numbers. */
    money?: boolean;
    adjustUrl: string;
    unit: string;
}) {
    const form = useForm({ email: '', direction: '1', amount: '', note: '' });
    const errors = form.errors as Record<string, string>;

    return (
        <>
            <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                {totals.map((t) => (
                    <div key={t.label} className="rounded-xl bg-card p-4 shadow-card">
                        <p className="text-xs font-medium text-muted-foreground">{t.label}</p>
                        <p className="mt-2 font-display text-2xl font-semibold tracking-tight tabular-nums">{t.value}</p>
                    </div>
                ))}
            </div>

            <Section title={`Add or remove ${unit}`} description="Use this for goodwill, corrections or a customer's gift. The shopper sees your note in their history.">
                <form
                    className="grid items-end gap-3 sm:grid-cols-[minmax(0,1.4fr)_9rem_minmax(0,1fr)_minmax(0,1.4fr)_auto]"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.transform((d) => ({ email: d.email, note: d.note, [money ? 'amount' : 'points']: (money ? (toPaise(d.amount) ?? 0) : Math.round(Number(d.amount))) * Number(d.direction) }));
                        form.post(adjustUrl, { preserveScroll: true, onSuccess: () => form.reset('amount', 'note') });
                    }}
                >
                    <Field label="Customer's email" error={errors.email}>
                        <Input type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} required />
                    </Field>
                    <Field label="Action">
                        <select value={form.data.direction} onChange={(e) => form.setData('direction', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-3 text-base md:text-sm">
                            <option value="1">Add</option>
                            <option value="-1">Remove</option>
                        </select>
                    </Field>
                    <Field label={money ? 'Amount (₹)' : 'Coins'} error={errors.points ?? errors.amount}>
                        <Input type="number" inputMode="decimal" min="0" step={money ? '0.01' : '1'} value={form.data.amount} onChange={(e) => form.setData('amount', e.target.value)} required />
                    </Field>
                    <Field label="Note (optional)">
                        <Input value={form.data.note} onChange={(e) => form.setData('note', e.target.value)} maxLength={120} placeholder="For example: sorry for the delay" />
                    </Field>
                    <Button type="submit" disabled={form.processing}>
                        Save
                    </Button>
                </form>
            </Section>

            <ListCard>
                <ListToolbar>
                    <div className="sm:w-80">
                        <SearchBox value={q} placeholder="Name or email" />
                    </div>
                </ListToolbar>
                {members.data.length === 0 ? (
                    <EmptyState icon={Coins} title={q ? 'No one matches' : `No ${unit} yet`} description={q ? 'Try a different search.' : `Shoppers appear here once they have ${unit}.`} />
                ) : (
                    <div role="group" aria-label="Balances">
                        <ListHead columns="minmax(0,1.2fr) minmax(0,1.4fr) 8rem" labels={['Customer', 'Email', 'Balance']} aligns={['left', 'left', 'right']} />
                        {members.data.map((m) => (
                            <ListRow key={m.id} columns="minmax(0,1.2fr) minmax(0,1.4fr) 8rem">
                                <span className="truncate font-semibold">{m.name}</span>
                                <span className="truncate text-sm text-muted-foreground">{m.email}</span>
                                <span className="text-sm font-semibold tabular-nums md:text-right">{format(m.amount)}</span>
                            </ListRow>
                        ))}
                    </div>
                )}
            </ListCard>
            <Pagination page={members} />

            {recent.length > 0 && (
                <Section title="Recent activity">
                    <ul className="divide-y text-sm">
                        {recent.map((r) => (
                            <li key={r.id} className="flex items-center justify-between gap-4 py-2.5">
                                <span className="min-w-0">
                                    <span className="block truncate font-medium">{r.customer}</span>
                                    <span className="block truncate text-xs text-muted-foreground">
                                        {r.note} · {new Date(r.date).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' })}
                                    </span>
                                </span>
                                <span className={r.amount > 0 ? 'font-semibold text-emerald-700 tabular-nums' : 'font-semibold text-muted-foreground tabular-nums'}>
                                    {r.amount > 0 ? '+' : ''}
                                    {format(r.amount)}
                                </span>
                            </li>
                        ))}
                    </ul>
                </Section>
            )}
        </>
    );
}
