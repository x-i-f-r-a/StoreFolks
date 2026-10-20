import { Head, router, useForm } from '@inertiajs/react';
import { Loader2, Sparkles, Trash2 } from 'lucide-react';

import { Field } from '@/components/admin/field';
import { Hint } from '@/components/admin/hint';
import { MoneyInput } from '@/components/admin/money-input';
import { PageContainer, PageHeader, Section } from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { formatDate, formatMoney, toPaise, toRupees } from '@/lib/format';
import { destroy, index, store, update } from '@/routes/discounts';
import { confirmDialog } from '@/components/admin/confirm';
import { SaveBar } from '@/components/admin/save-bar';
import { Select } from '@/components/admin/select';

type Discount = {
    id: number;
    code: string;
    title: string | null;
    type: 'percentage' | 'fixed' | 'free_shipping';
    value: number;
    min_subtotal: number | null;
    usage_limit: number | null;
    once_per_customer: boolean;
    starts_at: string | null;
    ends_at: string | null;
    is_active: boolean;
};

/** ISO timestamp to value for <input type="datetime-local">. */
const toLocal = (iso: string | null) => {
    if (!iso) {
        return '';
    }

    const d = new Date(iso);
    const pad = (n: number) => String(n).padStart(2, '0');

    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
};

function randomCode() {
    return Array.from({ length: 8 }, () => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[Math.floor(Math.random() * 32)]).join('');
}

export default function DiscountForm({ discount }: { discount: Discount | null }) {
    const form = useForm({
        code: discount?.code ?? '',
        title: discount?.title ?? '',
        type: discount?.type ?? 'percentage',
        value: discount ? (discount.type === 'fixed' ? toRupees(discount.value) : String(discount.value)) : '',
        min_subtotal: toRupees(discount?.min_subtotal ?? null),
        usage_limit: discount?.usage_limit ? String(discount.usage_limit) : '',
        once_per_customer: discount?.once_per_customer ?? false,
        starts_at: toLocal(discount?.starts_at ?? null),
        ends_at: toLocal(discount?.ends_at ?? null),
        is_active: discount?.is_active ?? true,
    });
    const { data, setData, errors } = form;

    const amount = data.type === 'fixed' ? toPaise(data.value) : null;
    const offer = data.type === 'free_shipping' ? 'Free shipping' : data.type === 'fixed' ? (amount ? `${formatMoney(amount)} off` : null) : data.value ? `${data.value}% off` : null;
    const minimum = toPaise(data.min_subtotal);
    const summary = [
        offer ? `${offer}${minimum ? ` orders of ${formatMoney(minimum)} or more` : ' the whole order'}.` : 'Choose a type and value to see a summary.',
        data.usage_limit && `Can be used ${data.usage_limit} time${data.usage_limit === '1' ? '' : 's'} in total.`,
        data.once_per_customer && 'One use per customer.',
        data.starts_at && `Starts ${formatDate(new Date(data.starts_at).toISOString(), true)}.`,
        data.ends_at && `Ends ${formatDate(new Date(data.ends_at).toISOString(), true)}.`,
        !data.is_active && 'Currently switched off.',
    ]
        .filter(Boolean)
        .join(' ');

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({
            ...d,
            code: d.code.toUpperCase(),
            value: d.type === 'free_shipping' ? 0 : d.type === 'fixed' ? (toPaise(d.value) ?? 0) : Number(d.value || 0),
            min_subtotal: toPaise(d.min_subtotal),
            usage_limit: d.usage_limit ? Number(d.usage_limit) : null,
            starts_at: d.starts_at ? new Date(d.starts_at).toISOString() : null,
            ends_at: d.ends_at ? new Date(d.ends_at).toISOString() : null,
        }));

        if (discount) {
            form.put(update.url(discount.id));
        } else {
            form.post(store.url());
        }
    };

    return (
        <>
            <Head title={discount ? discount.code : 'Create discount'} />
            <form onSubmit={submit}>
                <PageContainer narrow>
                    <PageHeader
                        backHref={index.url()}
                        backLabel="All discounts"
                        title={discount ? <span className="font-mono tracking-wide">{discount.code}</span> : 'Create discount'}
                        description={discount ? undefined : 'A code customers type at checkout.'}
                        actions={
                            <>
                                {discount && (
                                    <Hint label="Delete discount">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="icon"
                                            aria-label="Delete discount"
                                            onClick={async () => {
                                                if (await confirmDialog({ title: 'Delete this discount?', description: 'Customers will no longer be able to use the code. Past orders keep the discount they received.', confirm: 'Delete discount', destructive: true })) {
                                                    router.delete(destroy.url(discount.id));
                                                }
                                            }}
                                        >
                                            <Trash2 />
                                        </Button>
                                    </Hint>
                                )}
                                <Button type="submit" disabled={form.processing}>
                                    {form.processing && <Loader2 className="animate-spin" />}
                                    Save
                                </Button>
                            </>
                        }
                    />

                    <p className="flex items-start gap-2 rounded-xl bg-brand/8 p-4 text-sm" role="status" aria-label="What this discount does">
                        <Sparkles className="mt-0.5 size-4 shrink-0 text-brand" aria-hidden="true" />
                        <span>{summary}</span>
                    </p>

                    <Section split title="Discount code" description="Customers type this at checkout.">
                        <div className="grid gap-4">
                            <Field label="Code" htmlFor="code" required error={errors.code} hint="Letters and numbers, no spaces.">
                                <div className="flex gap-2">
                                    <Input id="code" className="font-mono uppercase" value={data.code} onChange={(e) => setData('code', e.target.value.toUpperCase())} autoFocus={!discount} />
                                    <Button type="button" variant="outline" onClick={() => setData('code', randomCode())}>
                                        Generate
                                    </Button>
                                </div>
                            </Field>
                            <Field label="Internal title" htmlFor="title" error={errors.title}>
                                <Input id="title" value={data.title} onChange={(e) => setData('title', e.target.value)} placeholder="e.g. Diwali sale" />
                            </Field>
                        </div>
                    </Section>

                    <Section split title="Value" description="What the customer gets off.">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label="Type" htmlFor="type" error={errors.type}>
                                <Select
                                    id="type"
                                    options={[
                                        { value: 'percentage', label: 'Percentage', description: 'Take a percent off the order' },
                                        { value: 'fixed', label: 'Fixed amount', description: 'Take a set rupee amount off' },
                                        { value: 'free_shipping', label: 'Free shipping', description: 'Remove the delivery charge' },
                                    ]}
                                    value={data.type}
                                    onChange={(v) => v && setData('type', v as Discount['type'])}
                                />
                            </Field>
                            {data.type !== 'free_shipping' && (
                                <Field label={data.type === 'percentage' ? 'Percentage off' : 'Amount off'} htmlFor="value" error={errors.value}>
                                    {data.type === 'fixed' ? (
                                        <MoneyInput id="value" value={data.value} onChange={(v) => setData('value', v)} invalid={!!errors.value} />
                                    ) : (
                                        <div className="relative">
                                            <Input id="value" inputMode="numeric" value={data.value} onChange={(e) => setData('value', e.target.value.replace(/\D/g, '').slice(0, 3))} className="pr-8" />
                                            <span className="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-muted-foreground">%</span>
                                        </div>
                                    )}
                                </Field>
                            )}
                        </div>
                    </Section>

                    <Section split title="Conditions" description="Limits that keep the offer under control.">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label="Minimum order value" htmlFor="min" error={errors.min_subtotal} hint="Leave empty for no minimum.">
                                <MoneyInput id="min" value={data.min_subtotal} onChange={(v) => setData('min_subtotal', v)} />
                            </Field>
                            <Field label="Total usage limit" htmlFor="limit" error={errors.usage_limit} hint="Leave empty for unlimited.">
                                <Input id="limit" inputMode="numeric" value={data.usage_limit} onChange={(e) => setData('usage_limit', e.target.value.replace(/\D/g, ''))} />
                            </Field>
                            <label className="flex items-center gap-2 text-sm sm:col-span-2">
                                <Checkbox checked={data.once_per_customer} onCheckedChange={(c) => setData('once_per_customer', c === true)} />
                                Limit to one use per customer
                            </label>
                        </div>
                    </Section>

                    <Section split title="Active dates" description="Leave both empty to run it until you turn it off.">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label="Starts" htmlFor="starts" error={errors.starts_at}>
                                <Input id="starts" type="datetime-local" value={data.starts_at} onChange={(e) => setData('starts_at', e.target.value)} />
                            </Field>
                            <Field label="Ends" htmlFor="ends" error={errors.ends_at}>
                                <Input id="ends" type="datetime-local" value={data.ends_at} onChange={(e) => setData('ends_at', e.target.value)} />
                            </Field>
                            <label className="flex items-center gap-2 text-sm sm:col-span-2">
                                <Checkbox checked={data.is_active} onCheckedChange={(c) => setData('is_active', c === true)} />
                                Discount is active
                            </label>
                        </div>
                    </Section>
                </PageContainer>
                <SaveBar dirty={form.isDirty} processing={form.processing} onDiscard={() => form.reset()} label="Save" />
            </form>
        </>
    );
}

DiscountForm.layout = {
    breadcrumbs: [
        { title: 'Discounts', href: '/discounts' },
        { title: 'Discount', href: '#' },
    ],
};
