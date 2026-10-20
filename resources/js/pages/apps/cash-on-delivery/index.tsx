import { Head, useForm } from '@inertiajs/react';

import { Field } from '@/components/admin/field';
import { MoneyInput } from '@/components/admin/money-input';
import { PageContainer, PageHeader, Section } from '@/components/admin/page-header';
import { SaveBar } from '@/components/admin/save-bar';
import { MultiSelect, Select } from '@/components/admin/select';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { toPaise, toRupees } from '@/lib/format';
import { update } from '@/routes/cod';

type Rules = {
    enabled: boolean;
    label: string;
    note: string;
    fee_type: 'none' | 'flat' | 'percent';
    fee_amount: number;
    free_above: number;
    min_order: number;
    max_order: number;
    states: string[];
    allow_pincodes: string[];
    block_pincodes: string[];
    block_contacts: string[];
    max_open_per_phone: number;
    exclude_categories: number[];
};

type Props = {
    rules: Rules;
    states: string[];
    categories: { id: number; title: string }[];
    stats: { orders: number; cancelled: number; paid: number; waiting: number };
};

const list = (items: string[]) => items.join('\n');

export default function CashOnDelivery({ rules, states, categories, stats }: Props) {
    const initial = {
        enabled: rules.enabled,
        label: rules.label,
        note: rules.note,
        fee_type: rules.fee_type,
        fee_amount: rules.fee_type === 'percent' ? String(rules.fee_amount) : toRupees(rules.fee_amount),
        free_above: toRupees(rules.free_above),
        min_order: toRupees(rules.min_order),
        max_order: toRupees(rules.max_order),
        states: rules.states,
        allow_pincodes: list(rules.allow_pincodes),
        block_pincodes: list(rules.block_pincodes),
        block_contacts: list(rules.block_contacts),
        max_open_per_phone: String(rules.max_open_per_phone),
        exclude_categories: rules.exclude_categories,
    };
    const form = useForm(initial);
    const d = form.data;
    const err = form.errors as Record<string, string>;
    const off = !d.enabled;
    const cancelledShare = stats.orders > 0 ? Math.round((stats.cancelled / stats.orders) * 100) : 0;

    return (
        <>
            <Head title="Cash on delivery" />
            <PageContainer narrow>
                <PageHeader eyebrow="Payments" title="Cash on delivery" description="Let customers pay when the order arrives, and keep fake or risky orders out." />

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.transform((x) => ({
                            ...x,
                            fee_amount: x.fee_type === 'percent' ? Number(x.fee_amount || 0) : (toPaise(x.fee_amount) ?? 0),
                            free_above: toPaise(x.free_above) ?? 0,
                            min_order: toPaise(x.min_order) ?? 0,
                            max_order: toPaise(x.max_order) ?? 0,
                            max_open_per_phone: Number(x.max_open_per_phone || 0),
                        }));
                        form.put(update.url(), { preserveScroll: true, onSuccess: () => form.setDefaults() });
                    }}
                    className="space-y-6 pb-20"
                >
                    <Section split title="Availability" description="Shoppers see it at checkout while it is on.">
                        <div className="grid gap-4">
                            <label className="flex items-center gap-2 text-sm">
                                <Checkbox checked={d.enabled} onCheckedChange={(c) => form.setData('enabled', c === true)} />
                                Offer cash on delivery at checkout
                            </label>
                            <Field label="Name shoppers see" htmlFor="label" error={err.label}>
                                <Input id="label" value={d.label} maxLength={40} disabled={off} onChange={(e) => form.setData('label', e.target.value)} />
                            </Field>
                            <Field label="Message under it" htmlFor="note" error={err.note} hint="One line, for example how to pay the courier.">
                                <Input id="note" value={d.note} maxLength={160} disabled={off} onChange={(e) => form.setData('note', e.target.value)} />
                            </Field>
                        </div>
                    </Section>

                    <Section split title="Fee" description="An extra charge for handling cash, added to the order total.">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label="Type" htmlFor="fee_type">
                                <Select
                                    id="fee_type"
                                    portal={false}
                                    options={[
                                        { value: 'none', label: 'No fee' },
                                        { value: 'flat', label: 'A fixed amount' },
                                        { value: 'percent', label: 'A percentage of the order' },
                                    ]}
                                    value={d.fee_type}
                                    onChange={(v) => form.setData('fee_type', (v ?? 'none') as Rules['fee_type'])}
                                />
                            </Field>
                            {d.fee_type !== 'none' && (
                                <Field label={d.fee_type === 'percent' ? 'Percentage' : 'Amount'} htmlFor="fee_amount" error={err.fee_amount}>
                                    {d.fee_type === 'percent' ? (
                                        <Input id="fee_amount" inputMode="decimal" value={d.fee_amount} disabled={off} onChange={(e) => form.setData('fee_amount', e.target.value)} />
                                    ) : (
                                        <MoneyInput id="fee_amount" value={d.fee_amount} disabled={off} onChange={(v) => form.setData('fee_amount', v)} />
                                    )}
                                </Field>
                            )}
                            {d.fee_type !== 'none' && (
                                <Field label="No fee on orders of" htmlFor="free_above" hint="Leave empty to always charge." className="sm:col-span-2">
                                    <MoneyInput id="free_above" value={d.free_above} disabled={off} onChange={(v) => form.setData('free_above', v)} />
                                </Field>
                            )}
                        </div>
                    </Section>

                    <Section split title="Order value" description="Cash on delivery is offered only for orders within these limits.">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label="Smallest order" htmlFor="min_order" error={err.min_order} hint="Empty means no minimum.">
                                <MoneyInput id="min_order" value={d.min_order} disabled={off} onChange={(v) => form.setData('min_order', v)} />
                            </Field>
                            <Field label="Largest order" htmlFor="max_order" error={err.max_order} hint="Big cash orders are the riskiest. Empty means no limit.">
                                <MoneyInput id="max_order" value={d.max_order} disabled={off} onChange={(v) => form.setData('max_order', v)} />
                            </Field>
                        </div>
                    </Section>

                    <Section split title="Where" description="Limit cash on delivery to places your couriers deliver and collect reliably.">
                        <div className="grid gap-4">
                            <Field label="Only in these states" htmlFor="states" hint="Leave empty for every state.">
                                <MultiSelect id="states" portal={false} options={states.map((s) => ({ value: s, label: s }))} value={d.states} onChange={(v) => form.setData('states', v)} />
                            </Field>
                            <Field label="Only these PIN codes" htmlFor="allow" error={err.allow_pincodes} hint="One per line or separated by commas. Leave empty for no limit.">
                                <Textarea id="allow" rows={3} value={d.allow_pincodes} disabled={off} onChange={(e) => form.setData('allow_pincodes', e.target.value)} />
                            </Field>
                            <Field label="Never in these PIN codes" htmlFor="block" error={err.block_pincodes} hint="Areas where cash orders keep coming back.">
                                <Textarea id="block" rows={3} value={d.block_pincodes} disabled={off} onChange={(e) => form.setData('block_pincodes', e.target.value)} />
                            </Field>
                        </div>
                    </Section>

                    <Section split title="Protection" description="Keep fake and repeat orders away. Shoppers who are stopped are asked to pay online.">
                        <div className="grid gap-4">
                            <Field label="Cash orders waiting per phone number" htmlFor="open" error={err.max_open_per_phone} hint="How many unpaid cash orders one number may have at a time. 0 means no limit. 1 or 2 stops people placing many orders at once.">
                                <Input id="open" inputMode="numeric" value={d.max_open_per_phone} disabled={off} onChange={(e) => form.setData('max_open_per_phone', e.target.value.replace(/\D/g, ''))} className="max-w-32" />
                            </Field>
                            <Field label="Blocked phone numbers and emails" htmlFor="contacts" hint="One per line. Shoppers on this list cannot use cash on delivery, and are not told why.">
                                <Textarea id="contacts" rows={3} value={d.block_contacts} disabled={off} onChange={(e) => form.setData('block_contacts', e.target.value)} />
                            </Field>
                            <Field label="Categories that cannot be paid in cash" htmlFor="cats" hint="If any product in the cart belongs to one, cash on delivery is not offered.">
                                <MultiSelect id="cats" portal={false} options={categories.map((c) => ({ value: c.id, label: c.title }))} value={d.exclude_categories} onChange={(v) => form.setData('exclude_categories', v)} />
                            </Field>
                        </div>
                    </Section>

                    <Section split title="Last 30 days" description="How your cash orders are doing.">
                        <dl className="grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                            {[
                                ['Cash orders', stats.orders],
                                ['Waiting for payment', stats.waiting],
                                ['Paid', stats.paid],
                                ['Cancelled', `${stats.cancelled}${stats.orders ? ` (${cancelledShare}%)` : ''}`],
                            ].map(([label, value]) => (
                                <div key={label}>
                                    <dt className="text-muted-foreground">{label}</dt>
                                    <dd className="text-xl font-semibold tabular-nums">{value}</dd>
                                </div>
                            ))}
                        </dl>
                    </Section>

                    <SaveBar dirty={form.isDirty} processing={form.processing} onDiscard={() => form.reset()} />
                </form>
            </PageContainer>
        </>
    );
}
