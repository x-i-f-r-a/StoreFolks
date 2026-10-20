import { Head, useForm } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';

import { Field } from '@/components/admin/field';
import { PageContainer, PageHeader, Section } from '@/components/admin/page-header';
import { TagInput } from '@/components/admin/tag-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { index, show, store, update } from '@/routes/customers';
import { SaveBar } from '@/components/admin/save-bar';
import { Select } from '@/components/admin/select';

type Address = {
    name: string | null;
    phone: string | null;
    line1: string;
    line2: string | null;
    city: string;
    state: string;
    pincode: string;
};

type Props = {
    customer: {
        id: number;
        first_name: string;
        last_name: string | null;
        email: string | null;
        phone: string | null;
        accepts_marketing: boolean;
        notes: string | null;
        tags: string[] | null;
        address: Address | null;
    } | null;
    states: string[];
};

export default function CustomerForm({ customer, states }: Props) {
    const form = useForm({
        first_name: customer?.first_name ?? '',
        last_name: customer?.last_name ?? '',
        email: customer?.email ?? '',
        phone: customer?.phone ?? '',
        accepts_marketing: customer?.accepts_marketing ?? false,
        notes: customer?.notes ?? '',
        tags: customer?.tags ?? ([] as string[]),
        address: {
            name: customer?.address?.name ?? '',
            phone: customer?.address?.phone ?? '',
            line1: customer?.address?.line1 ?? '',
            line2: customer?.address?.line2 ?? '',
            city: customer?.address?.city ?? '',
            state: customer?.address?.state ?? '',
            pincode: customer?.address?.pincode ?? '',
        },
    });
    const { data, setData } = form;
    const errors = form.errors as Record<string, string | undefined>;
    const setAddress = (patch: Partial<typeof data.address>) => setData('address', { ...data.address, ...patch });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();

        if (customer) {
            form.put(update.url(customer.id));
        } else {
            form.post(store.url());
        }
    };

    return (
        <>
            <Head title={customer ? 'Edit customer' : 'Add customer'} />
            <form onSubmit={submit}>
                <PageContainer narrow>
                    <PageHeader
                        backHref={customer ? show.url(customer.id) : index.url()}
                        backLabel={customer ? 'Back to customer' : 'All customers'}
                        title={customer ? 'Edit customer' : 'Add customer'}
                        actions={
                            <Button type="submit" disabled={form.processing}>
                                {form.processing && <Loader2 className="animate-spin" />}
                                Save
                            </Button>
                        }
                    />

                    <Section split title="Customer" description="How you reach them. Email or mobile is enough.">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label="First name" htmlFor="first_name" required error={errors.first_name}>
                                <Input id="first_name" value={data.first_name} onChange={(e) => setData('first_name', e.target.value)} autoFocus={!customer} />
                            </Field>
                            <Field label="Last name" htmlFor="last_name" error={errors.last_name}>
                                <Input id="last_name" value={data.last_name} onChange={(e) => setData('last_name', e.target.value)} />
                            </Field>
                            <Field label="Email" htmlFor="email" error={errors.email}>
                                <Input id="email" type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} />
                            </Field>
                            <Field label="Mobile number" htmlFor="phone" error={errors.phone}>
                                <Input id="phone" type="tel" inputMode="numeric" maxLength={10} value={data.phone} onChange={(e) => setData('phone', e.target.value.replace(/\D/g, ''))} />
                            </Field>
                            <label className="flex items-center gap-2 text-sm sm:col-span-2">
                                <Checkbox checked={data.accepts_marketing} onCheckedChange={(c) => setData('accepts_marketing', c === true)} />
                                Customer agreed to receive marketing messages
                            </label>
                        </div>
                    </Section>

                    <Section split title="Default address" description="Pre-filled when you create an order for this customer.">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label="Name" htmlFor="a_name" error={errors['address.name']}>
                                <Input id="a_name" value={data.address.name} onChange={(e) => setAddress({ name: e.target.value })} />
                            </Field>
                            <Field label="Phone" htmlFor="a_phone" error={errors['address.phone']}>
                                <Input id="a_phone" inputMode="numeric" maxLength={10} value={data.address.phone} onChange={(e) => setAddress({ phone: e.target.value.replace(/\D/g, '') })} />
                            </Field>
                            <Field label="Address" htmlFor="line1" className="sm:col-span-2" error={errors['address.line1']}>
                                <Input id="line1" value={data.address.line1} onChange={(e) => setAddress({ line1: e.target.value })} />
                            </Field>
                            <Field label="Apartment, landmark" htmlFor="line2" className="sm:col-span-2" error={errors['address.line2']}>
                                <Input id="line2" value={data.address.line2} onChange={(e) => setAddress({ line2: e.target.value })} />
                            </Field>
                            <Field label="City" htmlFor="city" error={errors['address.city']}>
                                <Input id="city" value={data.address.city} onChange={(e) => setAddress({ city: e.target.value })} />
                            </Field>
                            <Field label="PIN code" htmlFor="pincode" error={errors['address.pincode']}>
                                <Input id="pincode" inputMode="numeric" maxLength={6} value={data.address.pincode} onChange={(e) => setAddress({ pincode: e.target.value.replace(/\D/g, '') })} />
                            </Field>
                            <Field label="State" htmlFor="state" className="sm:col-span-2" error={errors['address.state']}>
                                <Select id="state" placeholder="Select state" options={states.map((s) => ({ value: s, label: s }))} value={data.address.state || null} onChange={(v) => setAddress({ state: v ?? '' })} clearable />
                            </Field>
                        </div>
                    </Section>

                    <Section split title="Notes and tags" description="Only you see these.">
                        <div className="grid gap-4">
                            <Field label="Notes" htmlFor="notes" error={errors.notes}>
                                <Textarea id="notes" rows={3} value={data.notes} onChange={(e) => setData('notes', e.target.value)} />
                            </Field>
                            <Field label="Tags" htmlFor="tags">
                                <TagInput id="tags" value={data.tags} onChange={(t) => setData('tags', t)} />
                            </Field>
                        </div>
                    </Section>
                </PageContainer>
                <SaveBar dirty={form.isDirty} processing={form.processing} onDiscard={() => form.reset()} label="Save" />
            </form>
        </>
    );
}

CustomerForm.layout = {
    breadcrumbs: [
        { title: 'Customers', href: '/customers' },
        { title: 'Customer', href: '#' },
    ],
};
