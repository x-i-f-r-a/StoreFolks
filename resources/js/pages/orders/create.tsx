import { Head, useForm } from '@inertiajs/react';
import { ImageIcon, Loader2, Minus, PackagePlus, Plus, Search, Trash2, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

import { EmptyState } from '@/components/admin/empty-state';
import { Field } from '@/components/admin/field';
import { Hint } from '@/components/admin/hint';
import { Thumb } from '@/components/admin/list';
import { MoneyInput } from '@/components/admin/money-input';
import { PageContainer, PageHeader, Section } from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Select } from '@/components/admin/select';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { formatMoney, toPaise } from '@/lib/format';
import { index, store } from '@/routes/orders';
import { customers as searchCustomers, variants as searchVariants } from '@/routes/search';

type VariantHit = {
    id: number;
    product: string;
    variant: string | null;
    sku: string | null;
    price: number;
    stock: number | null;
    image: string | null;
};

type CustomerHit = {
    id: number;
    first_name: string;
    last_name: string | null;
    email: string | null;
    phone: string | null;
    addresses: { name: string; phone: string | null; line1: string; line2: string | null; city: string; state: string; pincode: string }[];
};

type Line = VariantHit & { quantity: number };

type Props = {
    shippingRates: { id: number; name: string; price: number; min_subtotal: number | null; max_subtotal: number | null }[];
    states: string[];
};

function useSearch<T>(url: (q: string) => string, query: string) {
    const [results, setResults] = useState<T[]>([]);

    useEffect(() => {
        const t = setTimeout(async () => {
            try {
                const res = await fetch(url(query), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                setResults(res.ok ? await res.json() : []);
            } catch {
                setResults([]);
            }
        }, 250);

        return () => clearTimeout(t);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [query]);

    return results;
}

/** Closes a floating result list on Escape or a click elsewhere, the way a combobox should. */
function useDismiss<T extends HTMLElement>(open: boolean, close: () => void) {
    const ref = useRef<T>(null);

    useEffect(() => {
        if (!open) {
            return;
        }

        const onDown = (e: MouseEvent) => {
            if (ref.current && !ref.current.contains(e.target as Node)) {
                close();
            }
        };
        const onKey = (e: KeyboardEvent) => e.key === 'Escape' && close();
        document.addEventListener('mousedown', onDown);
        document.addEventListener('keydown', onKey);

        return () => {
            document.removeEventListener('mousedown', onDown);
            document.removeEventListener('keydown', onKey);
        };
    }, [open, close]);

    return ref;
}

export default function OrderCreate({ shippingRates, states }: Props) {
    const [lines, setLines] = useState<Line[]>([]);
    const [productQuery, setProductQuery] = useState('');
    const [productOpen, setProductOpen] = useState(false);
    const [customerQuery, setCustomerQuery] = useState('');
    const [customer, setCustomer] = useState<CustomerHit | null>(null);
    const [customerOpen, setCustomerOpen] = useState(false);
    const [shippingChoice, setShippingChoice] = useState<string>('none');
    const [customShipping, setCustomShipping] = useState('');

    const productRef = useDismiss<HTMLDivElement>(productOpen, () => setProductOpen(false));
    const customerRef = useDismiss<HTMLDivElement>(customerOpen, () => setCustomerOpen(false));
    const variantHits = useSearch<VariantHit>((q) => searchVariants.url({ query: { q } }), productQuery);
    const customerHits = useSearch<CustomerHit>((q) => searchCustomers.url({ query: { q } }), customerQuery);

    const form = useForm({
        customer: { first_name: '', last_name: '', email: '', phone: '' },
        shipping_address: { name: '', phone: '', line1: '', line2: '', city: '', state: '', pincode: '' },
        payment_method: 'cod',
        mark_paid: false,
        notify_customer: false,
        discount_code: '',
        notes: '',
    });
    const { data, setData } = form;
    const errors = form.errors as Record<string, string | undefined>;

    const subtotal = lines.reduce((s, l) => s + l.price * l.quantity, 0);

    const addLine = (v: VariantHit) => {
        setLines((ls) =>
            ls.some((l) => l.id === v.id)
                ? ls.map((l) => (l.id === v.id ? { ...l, quantity: l.quantity + 1 } : l))
                : [...ls, { ...v, quantity: 1 }],
        );
        setProductQuery('');
        setProductOpen(false);
    };

    const pickCustomer = (c: CustomerHit) => {
        setCustomer(c);
        setCustomerOpen(false);
        setCustomerQuery('');
        const a = c.addresses[0];

        if (a) {
            setData('shipping_address', {
                name: a.name,
                phone: a.phone ?? '',
                line1: a.line1,
                line2: a.line2 ?? '',
                city: a.city,
                state: a.state,
                pincode: a.pincode,
            });
        }
    };

    const setAddr = (patch: Partial<typeof data.shipping_address>) => setData('shipping_address', { ...data.shipping_address, ...patch });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        const addressFilled = Object.values(data.shipping_address).some((v) => v.trim());
        const rate = shippingChoice !== 'none' && shippingChoice !== 'custom' ? Number(shippingChoice) : null;

        form.transform((d) => ({
            items: lines.map((l) => ({ variant_id: l.id, quantity: l.quantity })),
            customer_id: customer?.id ?? null,
            customer: customer ? null : d.customer.first_name ? d.customer : null,
            email: customer?.email ?? (d.customer.email || null),
            phone: customer?.phone ?? (d.customer.phone || null),
            shipping_address: addressFilled ? d.shipping_address : null,
            payment_method: d.payment_method,
            mark_paid: d.mark_paid,
            notify_customer: d.notify_customer,
            discount_code: d.discount_code || null,
            shipping_rate_id: rate,
            shipping_amount: shippingChoice === 'custom' ? (toPaise(customShipping) ?? 0) : null,
            shipping_method: shippingChoice === 'custom' ? 'Custom' : null,
            notes: d.notes || null,
        }));
        form.post(store.url());
    };

    return (
        <>
            <Head title="Create order" />
            <form onSubmit={submit}>
                <PageContainer>
                    <PageHeader
                        backHref={index.url()}
                        backLabel="All orders"
                        title="Create order"
                        actions={
                            <Button type="submit" disabled={form.processing || lines.length === 0}>
                                {form.processing && <Loader2 className="animate-spin" />}
                                Create order
                            </Button>
                        }
                    />

                    <div className="grid gap-6 lg:grid-cols-[1fr_22rem]">
                        <div className="flex min-w-0 flex-col gap-6">
                            <Section title="Products">
                                <div className="relative" ref={productRef}>
                                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                    <Input
                                        className="pl-9"
                                        placeholder="Search products to add"
                                        value={productQuery}
                                        onFocus={() => setProductOpen(true)}
                                        onChange={(e) => {
                                            setProductQuery(e.target.value);
                                            setProductOpen(true);
                                        }}
                                        aria-label="Search products"
                                    />
                                    {productOpen && (
                                        <div role="listbox" aria-label="Matching products" className="scroll-light absolute z-20 mt-1 max-h-72 w-full overflow-y-auto rounded-xl border bg-popover shadow-pop">
                                            {variantHits.length === 0 ? (
                                                <p className="p-3 text-sm text-muted-foreground">No active products found.</p>
                                            ) : (
                                                variantHits.map((v) => (
                                                    <button
                                                        type="button"
                                                        key={v.id}
                                                        onClick={() => addLine(v)}
                                                        disabled={v.stock !== null && v.stock <= 0}
                                                        className="flex w-full items-center gap-3 px-3 py-2 text-left hover:bg-accent disabled:opacity-50"
                                                    >
                                                        <Thumb src={v.image} className="size-9" fallback={<ImageIcon className="size-4" />} />
                                                        <span className="min-w-0 flex-1">
                                                            <span className="block truncate text-sm font-medium">{v.product}</span>
                                                            <span className="block truncate text-xs text-muted-foreground">
                                                                {[v.variant, v.stock === null ? null : `${v.stock} in stock`].filter(Boolean).join(' · ')}
                                                            </span>
                                                        </span>
                                                        <span className="text-sm font-medium tabular-nums">{formatMoney(v.price)}</span>
                                                    </button>
                                                ))
                                            )}
                                        </div>
                                    )}
                                </div>

                                {lines.length === 0 ? (
                                    <EmptyState
                                        compact
                                        icon={PackagePlus}
                                        title="No products yet"
                                        description="Search above to add what the customer is buying."
                                    />
                                ) : (
                                    <ul className="mt-4 divide-y rounded-xl border">
                                        {lines.map((l) => (
                                            <li key={l.id} className="flex flex-wrap items-center gap-3 p-3">
                                                <Thumb src={l.image} className="size-11" fallback={<ImageIcon className="size-4" />} />
                                                <div className="min-w-0 flex-1 basis-40">
                                                    <p className="truncate text-sm font-semibold">{l.product}</p>
                                                    <p className="truncate text-xs text-muted-foreground tabular-nums">{[l.variant, formatMoney(l.price)].filter(Boolean).join(' · ')}</p>
                                                </div>
                                                <div className="flex items-center gap-1" role="group" aria-label={`Quantity of ${l.product}`}>
                                                    <Hint label="Decrease quantity">
                                                        <Button type="button" variant="outline" size="icon" className="size-8" aria-label="Decrease quantity" onClick={() => setLines((ls) => ls.map((x) => (x.id === l.id ? { ...x, quantity: Math.max(1, x.quantity - 1) } : x)))}>
                                                        <Minus className="size-3.5" />
                                                    </Button>
                                                    </Hint>
                                                    <span className="w-8 text-center text-sm font-semibold tabular-nums" aria-live="polite">{l.quantity}</span>
                                                    <Hint label="Increase quantity">
                                                        <Button type="button" variant="outline" size="icon" className="size-8" aria-label="Increase quantity" onClick={() => setLines((ls) => ls.map((x) => (x.id === l.id ? { ...x, quantity: x.quantity + 1 } : x)))}>
                                                        <Plus className="size-3.5" />
                                                    </Button>
                                                    </Hint>
                                                </div>
                                                <span className="w-24 text-right text-sm font-semibold tabular-nums">{formatMoney(l.price * l.quantity)}</span>
                                                <Hint label="Remove">
                                                    <Button type="button" variant="ghost" size="icon" className="size-8" aria-label={`Remove ${l.product}`} onClick={() => setLines((ls) => ls.filter((x) => x.id !== l.id))}>
                                                        <Trash2 className="size-4" />
                                                    </Button>
                                                </Hint>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                                {(errors.items || Object.keys(errors).some((k) => k.startsWith('items.'))) && (
                                    <p className="mt-2 text-sm text-destructive">
                                        {errors.items ?? Object.entries(errors).find(([k]) => k.startsWith('items.'))?.[1]}
                                    </p>
                                )}
                            </Section>

                            <Section title="Shipping address" description="Used for delivery and to work out CGST/SGST vs IGST.">
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field label="Name" htmlFor="s_name" error={errors['shipping_address.name']}>
                                        <Input id="s_name" value={data.shipping_address.name} onChange={(e) => setAddr({ name: e.target.value })} />
                                    </Field>
                                    <Field label="Phone" htmlFor="s_phone" error={errors['shipping_address.phone']}>
                                        <Input id="s_phone" inputMode="numeric" maxLength={10} value={data.shipping_address.phone} onChange={(e) => setAddr({ phone: e.target.value.replace(/\D/g, '') })} />
                                    </Field>
                                    <Field label="Address" htmlFor="s_line1" className="sm:col-span-2" error={errors['shipping_address.line1']}>
                                        <Input id="s_line1" value={data.shipping_address.line1} onChange={(e) => setAddr({ line1: e.target.value })} />
                                    </Field>
                                    <Field label="Apartment, landmark" htmlFor="s_line2" className="sm:col-span-2">
                                        <Input id="s_line2" value={data.shipping_address.line2} onChange={(e) => setAddr({ line2: e.target.value })} />
                                    </Field>
                                    <Field label="City" htmlFor="s_city" error={errors['shipping_address.city']}>
                                        <Input id="s_city" value={data.shipping_address.city} onChange={(e) => setAddr({ city: e.target.value })} />
                                    </Field>
                                    <Field label="PIN code" htmlFor="s_pin" error={errors['shipping_address.pincode']}>
                                        <Input id="s_pin" inputMode="numeric" maxLength={6} value={data.shipping_address.pincode} onChange={(e) => setAddr({ pincode: e.target.value.replace(/\D/g, '') })} />
                                    </Field>
                                    <Field label="State" htmlFor="s_state" className="sm:col-span-2" error={errors['shipping_address.state']}>
                                        <Select id="s_state" placeholder="Select state" options={states.map((s) => ({ value: s, label: s }))} value={data.shipping_address.state || null} onChange={(v) => setAddr({ state: v ?? '' })} clearable />
                                    </Field>
                                </div>
                            </Section>

                            <Section title="Notes">
                                <Textarea rows={3} aria-label="Order notes" value={data.notes} onChange={(e) => setData('notes', e.target.value)} placeholder="Internal notes about this order" />
                            </Section>
                        </div>

                        <div className="flex flex-col gap-6">
                            <Section title="Customer">
                                {customer ? (
                                    <div className="flex items-start justify-between gap-2">
                                        <div className="min-w-0 text-sm">
                                            <p className="font-semibold">{`${customer.first_name} ${customer.last_name ?? ''}`}</p>
                                            <p className="truncate text-muted-foreground">{[customer.email, customer.phone].filter(Boolean).join(' · ')}</p>
                                        </div>
                                        <Hint label="Choose a different customer">
                                            <Button type="button" variant="ghost" size="icon" className="size-8" aria-label="Remove customer" onClick={() => setCustomer(null)}>
                                                <X className="size-4" />
                                            </Button>
                                        </Hint>
                                    </div>
                                ) : (
                                    <div className="grid gap-3">
                                        <div className="relative" ref={customerRef}>
                                            <Input
                                                placeholder="Find an existing customer"
                                                value={customerQuery}
                                                aria-label="Find customer"
                                                onFocus={() => setCustomerOpen(true)}
                                                onChange={(e) => {
                                                    setCustomerQuery(e.target.value);
                                                    setCustomerOpen(true);
                                                }}
                                            />
                                            {customerOpen && customerHits.length > 0 && (
                                                <div role="listbox" aria-label="Matching customers" className="scroll-light absolute z-20 mt-1 max-h-60 w-full overflow-y-auto rounded-xl border bg-popover shadow-pop">
                                                    {customerHits.map((c) => (
                                                        <button type="button" key={c.id} onClick={() => pickCustomer(c)} className="block w-full px-3 py-2 text-left hover:bg-accent">
                                                            <span className="block text-sm font-medium">{`${c.first_name} ${c.last_name ?? ''}`}</span>
                                                            <span className="block text-xs text-muted-foreground">{[c.email, c.phone].filter(Boolean).join(' · ')}</span>
                                                        </button>
                                                    ))}
                                                </div>
                                            )}
                                        </div>
                                        <p className="text-center text-xs text-muted-foreground">or add a new customer</p>
                                        <Input placeholder="First name" aria-label="First name" value={data.customer.first_name} onChange={(e) => setData('customer', { ...data.customer, first_name: e.target.value })} />
                                        <Input placeholder="Last name" aria-label="Last name" value={data.customer.last_name} onChange={(e) => setData('customer', { ...data.customer, last_name: e.target.value })} />
                                        <Input type="email" placeholder="Email" aria-label="Email" value={data.customer.email} onChange={(e) => setData('customer', { ...data.customer, email: e.target.value })} />
                                        <Input type="tel" inputMode="numeric" maxLength={10} placeholder="Mobile number" aria-label="Mobile number" value={data.customer.phone} onChange={(e) => setData('customer', { ...data.customer, phone: e.target.value.replace(/\D/g, '') })} />
                                        {(errors['customer.email'] || errors['customer.phone']) && <p className="text-sm text-destructive">{errors['customer.email'] ?? errors['customer.phone']}</p>}
                                    </div>
                                )}
                            </Section>

                            <Section title="Payment">
                                <div className="grid gap-3">
                                    <Select
                                        aria-label="Payment method"
                                        options={[
                                            { value: 'cod', label: 'Cash on delivery' },
                                            { value: 'manual', label: 'Manual (UPI, bank transfer, cash)' },
                                        ]}
                                        value={data.payment_method}
                                        onChange={(v) => v && setData('payment_method', v)}
                                    />
                                    <label className="flex items-center gap-2 text-sm">
                                        <Checkbox checked={data.mark_paid} onCheckedChange={(c) => setData('mark_paid', c === true)} />
                                        Mark as paid
                                    </label>
                                    <label className="flex items-start gap-2 text-sm">
                                        <Checkbox className="mt-0.5" checked={data.notify_customer} onCheckedChange={(c) => setData('notify_customer', c === true)} />
                                        <span>
                                            Email an order confirmation
                                            <span className="block text-xs text-muted-foreground">Sent to the customer's email, if they have one.</span>
                                        </span>
                                    </label>
                                </div>
                            </Section>

                            <Section title="Discount and shipping">
                                <div className="grid gap-3">
                                    <Field label="Discount code" htmlFor="code" error={errors.discount_code}>
                                        <Input id="code" className="font-mono uppercase" value={data.discount_code} onChange={(e) => setData('discount_code', e.target.value.toUpperCase())} />
                                    </Field>
                                    <Field label="Shipping" htmlFor="ship">
                                        <Select
                                            id="ship"
                                            options={[
                                                { value: 'none', label: 'No shipping charge' },
                                                ...shippingRates.map((r) => ({ value: String(r.id), label: `${r.name} (${formatMoney(r.price)})` })),
                                                { value: 'custom', label: 'Custom amount' },
                                            ]}
                                            value={String(shippingChoice)}
                                            onChange={(v) => v && setShippingChoice(v)}
                                        />
                                    </Field>
                                    {shippingChoice === 'custom' && <MoneyInput aria-label="Custom shipping amount" value={customShipping} onChange={setCustomShipping} />}
                                </div>
                            </Section>

                            <Section title="Summary" className="lg:sticky lg:top-20">
                                <dl className="space-y-2 text-sm">
                                    <div className="flex justify-between">
                                        <dt className="text-muted-foreground">Items subtotal</dt>
                                        <dd className="font-display text-lg font-semibold tabular-nums">{formatMoney(subtotal)}</dd>
                                    </div>
                                </dl>
                                <p className="mt-3 text-xs text-muted-foreground">
                                    Discount, GST, shipping and COD fee are calculated when you create the order.
                                </p>
                            </Section>
                        </div>
                    </div>
                </PageContainer>
            </form>
        </>
    );
}

OrderCreate.layout = {
    breadcrumbs: [
        { title: 'Orders', href: '/orders' },
        { title: 'Create order', href: '/orders/create' },
    ],
};
