import { Head, router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Trash2, Truck } from 'lucide-react';
import { useState } from 'react';

import { EmptyState } from '@/components/admin/empty-state';
import { Field } from '@/components/admin/field';
import { Hint } from '@/components/admin/hint';
import { MoneyInput } from '@/components/admin/money-input';
import { Section } from '@/components/admin/page-header';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { formatMoney, toPaise, toRupees } from '@/lib/format';
import { destroy, store, update } from '@/routes/settings/shipping';
import { confirmDialog } from '@/components/admin/confirm';
import { Modal } from '@/components/admin/modal';

type Rate = {
    id: number;
    name: string;
    price: number;
    min_subtotal: number | null;
    max_subtotal: number | null;
    is_active: boolean;
};

function RateDialog({ rate, onClose }: { rate: Rate | null; onClose: () => void }) {
    const form = useForm({
        name: rate?.name ?? '',
        price: toRupees(rate?.price ?? 0),
        min_subtotal: toRupees(rate?.min_subtotal ?? null),
        max_subtotal: toRupees(rate?.max_subtotal ?? null),
        is_active: rate?.is_active ?? true,
    });

    return (
        <Modal
            open
            onOpenChange={(o) => !o && onClose()}
            title={<>{rate ? 'Edit rate' : 'Add shipping rate'}</>}
            description={<>Set a price, optionally limited to a range of order values. Use ₹0 for free shipping.</>}
            onSubmit={(e) => {
                e.preventDefault();
                    form.transform((d) => ({
                        ...d,
                        price: toPaise(d.price) ?? 0,
                        min_subtotal: toPaise(d.min_subtotal),
                        max_subtotal: toPaise(d.max_subtotal),
                    }));
                    const opts = { preserveScroll: true, onSuccess: onClose };

                    if (rate) {
                        form.patch(update.url(rate.id), opts);
                    } else {
                        form.post(store.url(), opts);
                    }
                    }}
            submit={{ label: 'Save', processing: form.processing }}
        >
            <Field label="Rate name" htmlFor="rname" required error={form.errors.name}>
                <Input id="rname" placeholder="Standard delivery" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
            </Field>
            <Field label="Price" htmlFor="rprice" error={form.errors.price}>
                <MoneyInput id="rprice" value={form.data.price} onChange={(v) => form.setData('price', v)} />
            </Field>
            <div className="grid grid-cols-2 gap-3">
                <Field label="Order value from" htmlFor="rmin" error={form.errors.min_subtotal}>
                    <MoneyInput id="rmin" value={form.data.min_subtotal} onChange={(v) => form.setData('min_subtotal', v)} />
                </Field>
                <Field label="Up to" htmlFor="rmax" error={form.errors.max_subtotal}>
                    <MoneyInput id="rmax" value={form.data.max_subtotal} onChange={(v) => form.setData('max_subtotal', v)} />
                </Field>
            </div>
            <label className="flex items-center gap-2 text-sm">
                <Checkbox checked={form.data.is_active} onCheckedChange={(c) => form.setData('is_active', c === true)} />
                Active
            </label>
            
        </Modal>
    );
}

export default function ShippingSettings({ rates }: { rates: Rate[] }) {
    const [editing, setEditing] = useState<Rate | 'new' | null>(null);

    const describe = (r: Rate) => {
        if (r.min_subtotal !== null && r.max_subtotal !== null) {
            return `Orders ${formatMoney(r.min_subtotal)} to ${formatMoney(r.max_subtotal)}`;
        }

        if (r.min_subtotal !== null) {
            return `Orders of ${formatMoney(r.min_subtotal)} or more`;
        }

        if (r.max_subtotal !== null) {
            return `Orders up to ${formatMoney(r.max_subtotal)}`;
        }

        return 'All orders';
    };

    return (
        <>
            <Head title="Shipping" />
            <Section
                split
                title="Shipping rates"
                description="What customers pay for delivery in India. Courier integrations (Delhivery, Shiprocket) arrive as apps."
            >
                {rates.length === 0 ? (
                    <EmptyState
                        icon={Truck}
                        title="No shipping rates yet"
                        description="Add a flat rate, or a free-shipping rate above a minimum order."
                        action={
                            <Button onClick={() => setEditing('new')}>
                                <Plus /> Add rate
                            </Button>
                        }
                    />
                ) : (
                    <ul className="divide-y rounded-xl border">
                        {rates.map((r) => (
                            <li key={r.id} className="flex items-center gap-3 p-3">
                                <div className="min-w-0 flex-1">
                                    <p className="flex items-center gap-2 truncate font-semibold">
                                        {r.name} {!r.is_active && <StatusBadge value="inactive" />}
                                    </p>
                                    <p className="text-xs text-muted-foreground">{describe(r)}</p>
                                </div>
                                <span className="text-sm font-semibold tabular-nums">{r.price === 0 ? 'Free' : formatMoney(r.price)}</span>
                                <Hint label="Edit rate">
                                    <Button variant="ghost" size="icon" className="size-8" aria-label={`Edit ${r.name}`} onClick={() => setEditing(r)}>
                                        <Pencil className="size-4" />
                                    </Button>
                                </Hint>
                                <Hint label="Delete rate">
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        className="size-8"
                                        aria-label={`Delete ${r.name}`}
                                        onClick={async () => (await confirmDialog({ title: `Delete ${r.name}?`, description: 'Customers will no longer see this rate at checkout.', confirm: 'Delete rate', destructive: true })) && router.delete(destroy.url(r.id), { preserveScroll: true })}
                                    >
                                        <Trash2 className="size-4" />
                                    </Button>
                                </Hint>
                            </li>
                        ))}
                    </ul>
                )}
                {rates.length > 0 && (
                    <Button className="mt-4" variant="outline" onClick={() => setEditing('new')}>
                        <Plus /> Add rate
                    </Button>
                )}
            </Section>

            {editing && <RateDialog rate={editing === 'new' ? null : editing} onClose={() => setEditing(null)} />}
        </>
    );
}
