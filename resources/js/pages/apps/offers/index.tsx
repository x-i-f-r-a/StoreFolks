import { Head, router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Tag, Trash2 } from 'lucide-react';
import { useState } from 'react';

import { confirmDialog } from '@/components/admin/confirm';
import { EmptyState } from '@/components/admin/empty-state';
import { Field } from '@/components/admin/field';
import { MoneyInput } from '@/components/admin/money-input';
import { Modal } from '@/components/admin/modal';
import { PageContainer, PageHeader } from '@/components/admin/page-header';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { formatMoney, toPaise, toRupees } from '@/lib/format';

type Offer = { id: number; kind: string; title: string; text: string | null; terms: string | null; code: string | null; min_amount: number | null; is_active: boolean };
type Kind = { value: string; label: string };

function OfferDialog({ offer, kinds, onClose }: { offer: Offer | null; kinds: Kind[]; onClose: () => void }) {
    const form = useForm({
        kind: offer?.kind ?? 'bank',
        title: offer?.title ?? '',
        text: offer?.text ?? '',
        terms: offer?.terms ?? '',
        code: offer?.code ?? '',
        min_amount: toRupees(offer?.min_amount ?? null),
        is_active: offer?.is_active ?? true,
    });

    return (
        <Modal
            open
            onOpenChange={(o) => !o && onClose()}
            title={offer ? 'Edit offer' : 'Add an offer'}
            description="It shows in the Best offers box on product pages. It does not change any price, so also create a discount code if the offer needs one."
            onSubmit={(e) => {
                e.preventDefault();
                form.transform((d) => ({ ...d, min_amount: toPaise(d.min_amount) }));
                const opts = { preserveScroll: true, onSuccess: onClose };
                offer ? form.patch(`/offers/${offer.id}`, opts) : form.post('/offers', opts);
            }}
            submit={{ label: 'Save', processing: form.processing }}
        >
            <Field label="Kind" htmlFor="okind">
                <select id="okind" value={form.data.kind} onChange={(e) => form.setData('kind', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-3 text-base md:text-sm">
                    {kinds.map((k) => (
                        <option key={k.value} value={k.value}>
                            {k.label}
                        </option>
                    ))}
                </select>
            </Field>
            <Field label="Headline" htmlFor="otitle" required error={form.errors.title}>
                <Input id="otitle" placeholder="10% instant discount" maxLength={80} value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} />
            </Field>
            <Field label="Details" htmlFor="otext" error={form.errors.text}>
                <Input id="otext" placeholder="On HDFC and ICICI credit cards, up to ₹1,500." maxLength={240} value={form.data.text} onChange={(e) => form.setData('text', e.target.value)} />
            </Field>
            <Field label="Terms and conditions (optional)" htmlFor="oterms" error={form.errors.terms}>
                <Input id="oterms" maxLength={500} value={form.data.terms} onChange={(e) => form.setData('terms', e.target.value)} />
            </Field>
            <div className="grid grid-cols-2 gap-3">
                <Field label="Code to copy (optional)" htmlFor="ocode" error={form.errors.code}>
                    <Input id="ocode" placeholder="FESTIVE10" maxLength={40} value={form.data.code} onChange={(e) => form.setData('code', e.target.value.toUpperCase())} />
                </Field>
                <Field label="Only for products from" htmlFor="omin" error={form.errors.min_amount}>
                    <MoneyInput id="omin" value={form.data.min_amount} onChange={(v) => form.setData('min_amount', v)} />
                </Field>
            </div>
            <label className="flex items-center gap-2 text-sm">
                <Checkbox checked={form.data.is_active} onCheckedChange={(c) => form.setData('is_active', c === true)} />
                Showing on product pages
            </label>
        </Modal>
    );
}

export default function Offers({ offers, kinds }: { offers: Offer[]; kinds: Kind[] }) {
    const [editing, setEditing] = useState<Offer | 'new' | null>(null);

    return (
        <>
            <Head title="Offers" />
            <PageContainer>
                <PageHeader
                    title="Offers"
                    description="Bank offers, UPI cashback, no-cost EMI and coupons, shown in a Best offers box on every product page."
                    actions={
                        <Button onClick={() => setEditing('new')}>
                            <Plus /> Add offer
                        </Button>
                    }
                />
                {offers.length === 0 ? (
                    <EmptyState icon={Tag} title="No offers yet" description="Add the first one, for example '10% instant discount on HDFC cards'." />
                ) : (
                    <ul className="divide-y rounded-xl bg-card shadow-card">
                        {offers.map((o) => (
                            <li key={o.id} className="flex items-center gap-3 p-4">
                                <div className="min-w-0 flex-1">
                                    <p className="flex items-center gap-2 truncate font-semibold">
                                        {o.title} {!o.is_active && <StatusBadge value="inactive" />}
                                    </p>
                                    <p className="truncate text-xs text-muted-foreground">
                                        {kinds.find((k) => k.value === o.kind)?.label}
                                        {o.text ? ` · ${o.text}` : ''}
                                        {o.code ? ` · Code ${o.code}` : ''}
                                        {o.min_amount ? ` · From ${formatMoney(o.min_amount)}` : ''}
                                    </p>
                                </div>
                                <Button variant="ghost" size="icon" aria-label={`Edit ${o.title}`} onClick={() => setEditing(o)}>
                                    <Pencil />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label={`Delete ${o.title}`}
                                    onClick={async () => {
                                        if (await confirmDialog({ title: 'Delete this offer?', description: 'It disappears from your product pages.', confirm: 'Delete', destructive: true })) {
                                            router.delete(`/offers/${o.id}`, { preserveScroll: true });
                                        }
                                    }}
                                >
                                    <Trash2 />
                                </Button>
                            </li>
                        ))}
                    </ul>
                )}
                {editing && <OfferDialog offer={editing === 'new' ? null : editing} kinds={kinds} onClose={() => setEditing(null)} />}
            </PageContainer>
        </>
    );
}

Offers.layout = { breadcrumbs: [{ title: 'Offers', href: '/offers' }] };
