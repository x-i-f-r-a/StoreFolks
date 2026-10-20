import { Head, Link, router, useForm } from '@inertiajs/react';
import { Ban, Check, CheckCircle2, Copy, ImageIcon, MoreHorizontal, Printer, RotateCcw, Truck } from 'lucide-react';
import { useState } from 'react';

import { Field } from '@/components/admin/field';
import { Hint } from '@/components/admin/hint';
import { Thumb } from '@/components/admin/list';
import { MoneyInput } from '@/components/admin/money-input';
import { PageContainer, PageHeader, Section } from '@/components/admin/page-header';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { useClipboard } from '@/hooks/use-clipboard';
import { cn } from '@/lib/utils';
import { Textarea } from '@/components/ui/textarea';
import { formatDate, formatMoney, initials, toPaise, toRupees } from '@/lib/format';
import { cancel, fulfill, invoice, paid, note, refund } from '@/routes/orders';
import { show as showCustomer } from '@/routes/customers';
import { index } from '@/routes/orders';
import { Select } from '@/components/admin/select';
import { Modal } from '@/components/admin/modal';

type Item = {
    id: number;
    title: string;
    variant_title: string | null;
    sku: string | null;
    image_url: string | null;
    quantity: number;
    fulfilled_quantity: number;
    refunded_quantity: number;
    unfulfilled_quantity: number;
    price: number;
    discount: number;
    tax_rate: number;
    tax_amount: number;
    total: number;
};

type Address = { name: string; phone?: string | null; line1: string; line2?: string | null; city: string; state: string; pincode: string };

type Order = {
    id: number;
    number: number;
    status: string;
    payment_status: string;
    fulfillment_status: string;
    payment_method: string;
    source: string;
    prices_include_tax: boolean;
    is_interstate: boolean;
    subtotal: number;
    discount_total: number;
    shipping_total: number;
    tax_total: number;
    cod_fee: number;
    total: number;
    refunded_total: number;
    discount_code: string | null;
    shipping_method: string | null;
    shipping_address: Address | null;
    email: string | null;
    phone: string | null;
    notes: string | null;
    cancel_reason: string | null;
    invoice_number: string | null;
    placed_at: string;
    customer: { id: number; full_name: string; email: string | null; phone: string | null; orders_count: number } | null;
    items: Item[];
    events: { id: number; type: string; message: string; created_at: string; user: { name: string } | null }[];
    fulfillments: { id: number; tracking_company: string | null; tracking_number: string | null; tracking_url: string | null; shipped_at: string; label_url: string | null; delivery_status: string | null; delivery_note: string | null; carrier: string | null }[];
};

type Props = {
    order: Order;
    tax: { cgst: number; sgst: number; igst: number };
    cancelReasons: string[];
    carriers: { id: string; label: string }[];
};

const methodLabel: Record<string, string> = {
    cod: 'Cash on delivery',
    manual: 'Manual payment',
    razorpay: 'Razorpay',
    cashfree: 'Cashfree',
};

/** "Email the customer" tick box shared by the ship, cancel and refund dialogs. Hidden when there is no email. */
function NotifyCustomer({ email, checked, onChange }: { email: string | null; checked: boolean; onChange: (v: boolean) => void }) {
    if (!email) {
        return null;
    }

    return (
        <label className="flex items-start gap-2 text-sm">
            <Checkbox className="mt-0.5" checked={checked} onCheckedChange={(c) => onChange(c === true)} />
            <span>
                Email the customer
                <span className="block text-xs text-muted-foreground">Sends an update to {email}</span>
            </span>
        </label>
    );
}

const deliveryLabel: Record<string, string> = { booked: 'Waiting for pickup', in_transit: 'On its way', out_for_delivery: 'Out for delivery', delivered: 'Delivered', returned: 'Returned to you' };

function FulfillDialog({ order, carriers, open, onClose }: { order: Order; carriers: { id: string; label: string }[]; open: boolean; onClose: () => void }) {
    const pending = order.items.filter((i) => i.unfulfilled_quantity > 0);
    const form = useForm({
        qty: Object.fromEntries(pending.map((i) => [i.id, i.unfulfilled_quantity])) as Record<number, number>,
        tracking_company: '',
        tracking_number: '',
        tracking_url: '',
        carrier: '',
        notify_customer: true,
    });
    const booking = carriers.find((c) => c.id === form.data.carrier);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({
            items: Object.entries(d.qty)
                .filter(([, q]) => q > 0)
                .map(([id, quantity]) => ({ order_item_id: Number(id), quantity })),
            carrier: d.carrier || null,
            tracking_company: d.carrier ? null : d.tracking_company || null,
            tracking_number: d.carrier ? null : d.tracking_number || null,
            tracking_url: d.carrier ? null : d.tracking_url || null,
            notify_customer: d.notify_customer,
        }));
        form.post(fulfill.url(order.id), { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <Dialog open={open} onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="max-h-[90svh] overflow-y-auto sm:max-w-lg">
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>Fulfil items</DialogTitle>
                        <DialogDescription>Choose what you are shipping and add tracking details.</DialogDescription>
                    </DialogHeader>
                    <ul className="divide-y rounded-xl border">
                        {pending.map((i) => (
                            <li key={i.id} className="flex items-center gap-3 p-3">
                                <div className="min-w-0 flex-1">
                                    <p className="truncate text-sm font-medium">{i.title}</p>
                                    <p className="text-xs text-muted-foreground">{i.variant_title}</p>
                                </div>
                                <Input
                                    type="number"
                                    min={0}
                                    max={i.unfulfilled_quantity}
                                    aria-label={`Quantity of ${i.title}`}
                                    className="w-20"
                                    value={form.data.qty[i.id]}
                                    onChange={(e) =>
                                        form.setData('qty', { ...form.data.qty, [i.id]: Math.min(i.unfulfilled_quantity, Math.max(0, Number(e.target.value))) })
                                    }
                                />
                                <span className="text-xs text-muted-foreground">of {i.unfulfilled_quantity}</span>
                            </li>
                        ))}
                    </ul>
                    {carriers.length > 0 && (
                        <Field label="How are you shipping?" htmlFor="carrier" error={(form.errors as Record<string, string>).carrier}>
                            <Select
                                id="carrier"
                                portal={false}
                                options={[{ value: '', label: 'I will add tracking myself' }, ...carriers.map((c) => ({ value: c.id, label: `Book with ${c.label}` }))]}
                                value={form.data.carrier}
                                onChange={(v) => form.setData('carrier', v ?? '')}
                            />
                        </Field>
                    )}
                    {booking ? (
                        <p className="rounded-lg bg-muted p-3 text-sm text-muted-foreground">
                            {booking.label} will create the shipment, give you the label and tracking number, and arrange pickup where it can. Tracking then updates by itself.
                        </p>
                    ) : (
                        <>
                            <Field label="Courier" htmlFor="company" error={form.errors.tracking_company}>
                                <Input id="company" placeholder="Delhivery, Shiprocket, India Post..." value={form.data.tracking_company} onChange={(e) => form.setData('tracking_company', e.target.value)} />
                            </Field>
                            <Field label="Tracking number" htmlFor="tn" error={form.errors.tracking_number}>
                                <Input id="tn" value={form.data.tracking_number} onChange={(e) => form.setData('tracking_number', e.target.value)} />
                            </Field>
                            <Field label="Tracking URL" htmlFor="tu" error={form.errors.tracking_url}>
                                <Input id="tu" type="url" value={form.data.tracking_url} onChange={(e) => form.setData('tracking_url', e.target.value)} />
                            </Field>
                        </>
                    )}
                    <NotifyCustomer email={order.email} checked={form.data.notify_customer} onChange={(v) => form.setData('notify_customer', v)} />
                    {Object.entries(form.errors).filter(([k]) => k.startsWith('items')).map(([k, m]) => (
                        <p key={k} className="text-sm text-destructive">{m}</p>
                    ))}
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={onClose}>Cancel</Button>
                        <Button type="submit" disabled={form.processing}>{form.processing && booking ? 'Booking…' : booking ? `Book with ${booking.label}` : 'Mark as fulfilled'}</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function CancelDialog({ order, reasons, open, onClose }: { order: Order; reasons: string[]; open: boolean; onClose: () => void }) {
    const form = useForm({ reason: reasons[0] ?? '', restock: true, notify_customer: true });

    return (
        <Modal
            open={open}
            onOpenChange={(o) => !o && onClose()}
            title={<>Cancel order #{order.number}</>}
            description={<>{order.payment_status === 'paid' ? 'The paid amount will be recorded as refunded. Return the money from your payment account.' : 'This cannot be undone.'}</>}
            kind="danger"
            cancelLabel="Keep order"
            onSubmit={(e) => {
                e.preventDefault();
                    form.post(cancel.url(order.id), { preserveScroll: true, onSuccess: onClose });
                    }}
            submit={{ label: 'Cancel order', processing: form.processing }}
        >
            <Field label="Reason" htmlFor="reason" error={form.errors.reason}>
                <Select id="reason" portal={false} options={reasons.map((r) => ({ value: r, label: r }))} value={form.data.reason} onChange={(v) => v && form.setData('reason', v)} />
            </Field>
            <label className="flex items-center gap-2 text-sm">
                <Checkbox checked={form.data.restock} onCheckedChange={(c) => form.setData('restock', c === true)} />
                Restock items
            </label>
            <NotifyCustomer email={order.email} checked={form.data.notify_customer} onChange={(v) => form.setData('notify_customer', v)} />
            {(form.errors as Record<string, string>).status && <p className="text-sm text-destructive">{(form.errors as Record<string, string>).status}</p>}
            
        </Modal>
    );
}

function RefundDialog({ order, open, onClose }: { order: Order; open: boolean; onClose: () => void }) {
    const max = order.total - order.refunded_total;
    const form = useForm({ amount: toRupees(max), reason: '', restock: false, notify_customer: true });

    return (
        <Modal
            open={open}
            onOpenChange={(o) => !o && onClose()}
            title="Refund"
            description={<>This records the refund. Send the money back from your payment account. Up to {formatMoney(max)} available.</>}
            cancelLabel="Close"
            onSubmit={(e) => {
                e.preventDefault();
                    form.transform((d) => ({ ...d, amount: toPaise(d.amount) ?? 0, reason: d.reason || null }));
                    form.post(refund.url(order.id), { preserveScroll: true, onSuccess: onClose });
                    }}
            submit={{ label: 'Record refund', processing: form.processing }}
        >
            <Field label="Amount" htmlFor="amount" error={form.errors.amount}>
                <MoneyInput id="amount" value={form.data.amount} onChange={(v) => form.setData('amount', v)} invalid={!!form.errors.amount} />
            </Field>
            <Field label="Reason" htmlFor="rreason" error={form.errors.reason}>
                <Input id="rreason" value={form.data.reason} onChange={(e) => form.setData('reason', e.target.value)} />
            </Field>
            <NotifyCustomer email={order.email} checked={form.data.notify_customer} onChange={(v) => form.setData('notify_customer', v)} />
            
        </Modal>
    );
}

/** Where the order is in its life: placed, paid, shipped. A cancelled order shows one stopped step. */
function Progress({ order }: { order: Order }) {
    const cancelled = order.status === 'cancelled';
    const paid = ['paid', 'partially_refunded', 'refunded'].includes(order.payment_status);
    const shipped = order.fulfillment_status === 'fulfilled';
    const steps = [
        { label: 'Placed', detail: formatDate(order.placed_at), done: true },
        { label: 'Paid', detail: paid ? 'Payment received' : order.payment_method === 'cod' ? 'Collect on delivery' : 'Waiting for payment', done: paid },
        { label: 'Shipped', detail: shipped ? 'All items sent' : order.fulfillment_status === 'partial' ? 'Partly sent' : 'Not shipped yet', done: shipped },
    ];

    if (cancelled) {
        return (
            <div className="flex items-center gap-3 rounded-xl bg-destructive-soft p-4 text-sm text-destructive" role="status">
                <Ban className="size-5 shrink-0" aria-hidden="true" />
                <div>
                    <p className="font-semibold">This order was cancelled</p>
                    {order.cancel_reason && <p className="text-foreground/80">{order.cancel_reason}</p>}
                </div>
            </div>
        );
    }

    const current = steps.findIndex((x) => !x.done);

    return (
        <ol aria-label="Order progress" className="grid grid-cols-3 gap-2 rounded-xl bg-card p-4 shadow-card sm:p-5">
            {steps.map((step, i) => (
                <li key={step.label} aria-current={i === current ? 'step' : undefined} className="relative">
                    <div className="flex items-center gap-2">
                        <span
                            className={cn(
                                'flex size-6 shrink-0 items-center justify-center rounded-full border-2 text-xs font-semibold transition-colors',
                                step.done ? 'border-success bg-success text-white' : i === current ? 'border-brand text-brand' : 'border-muted-foreground/30 text-muted-foreground',
                            )}
                        >
                            {step.done ? <Check className="size-3.5" aria-hidden="true" /> : i + 1}
                        </span>
                        <span className={cn('text-sm font-semibold', !step.done && i !== current && 'text-muted-foreground')}>{step.label}</span>
                    </div>
                    <p className="mt-1 pl-8 text-xs text-muted-foreground">{step.detail}</p>
                    {i < steps.length - 1 && <span aria-hidden="true" className={cn('absolute top-3 left-[calc(2rem+4.5rem)] hidden h-0.5 w-[calc(100%-7rem)] sm:block', step.done ? 'bg-success' : 'bg-border')} />}
                </li>
            ))}
        </ol>
    );
}

function CopyLine({ text, label }: { text: string; label: string }) {
    const [copied, copy] = useClipboard();

    return (
        <Hint label={copied === text ? 'Copied' : `Copy ${label}`}>
            <Button type="button" variant="ghost" size="icon-sm" className="size-6" aria-label={`Copy ${label}`} onClick={() => copy(text)}>
                {copied === text ? <Check className="text-success" /> : <Copy />}
            </Button>
        </Hint>
    );
}

export default function OrderShow({ order, tax, cancelReasons, carriers }: Props) {
    const [dialog, setDialog] = useState<'fulfill' | 'cancel' | 'refund' | null>(null);
    const noteForm = useForm({ note: '' });
    const cancelled = order.status === 'cancelled';
    const canFulfill = !cancelled && order.fulfillment_status !== 'fulfilled';
    const pendingItems = order.items.filter((i) => i.unfulfilled_quantity > 0);
    const addr = order.shipping_address;
    const canMarkPaid = !cancelled && order.payment_status === 'pending';
    const canRefund = !cancelled && ['paid', 'partially_refunded'].includes(order.payment_status);
    const canCancel = !cancelled && order.fulfillment_status === 'unfulfilled';
    const addressText = addr ? [addr.name, addr.line1, addr.line2, `${addr.city}, ${addr.state} ${addr.pincode}`, addr.phone && `+91 ${addr.phone}`].filter(Boolean).join('\n') : '';

    // The one thing most likely to be done next is the main button; the rest live in the menu.
    const next = canFulfill && pendingItems.length > 0 ? 'fulfill' : canMarkPaid ? 'paid' : null;

    return (
        <>
            <Head title={`Order #${order.number}`} />
            <PageContainer>
                <PageHeader
                    backHref={index.url()}
                    backLabel="All orders"
                    title={<span className="tabular-nums">Order #{order.number}</span>}
                    description={`Placed ${formatDate(order.placed_at, true)} · ${order.source === 'admin' ? 'Created manually' : 'Online store'}`}
                    actions={
                        <>
                            {next === 'fulfill' && (
                                <Button onClick={() => setDialog('fulfill')}>
                                    <Truck /> Fulfil items
                                </Button>
                            )}
                            {next === 'paid' && (
                                <Button onClick={() => router.post(paid.url(order.id), {}, { preserveScroll: true })}>
                                    <CheckCircle2 /> Mark as paid
                                </Button>
                            )}
                            <Button asChild variant="outline">
                                <a href={invoice.url(order.id)} target="_blank" rel="noreferrer">
                                    <Printer /> Invoice
                                </a>
                            </Button>
                            {(canMarkPaid && next !== 'paid') || canRefund || canCancel ? (
                                <DropdownMenu>
                                    <Hint label="More actions">
                                        <DropdownMenuTrigger asChild>
                                            <Button variant="outline" size="icon" aria-label="More order actions">
                                                <MoreHorizontal />
                                            </Button>
                                        </DropdownMenuTrigger>
                                    </Hint>
                                    <DropdownMenuContent align="end" className="min-w-48">
                                        {canMarkPaid && next !== 'paid' && (
                                            <DropdownMenuItem onSelect={() => router.post(paid.url(order.id), {}, { preserveScroll: true })}>
                                                <CheckCircle2 /> Mark as paid
                                            </DropdownMenuItem>
                                        )}
                                        {canRefund && (
                                            <DropdownMenuItem onSelect={() => setDialog('refund')}>
                                                <RotateCcw /> Record a refund
                                            </DropdownMenuItem>
                                        )}
                                        {canCancel && (
                                            <>
                                                <DropdownMenuSeparator />
                                                <DropdownMenuItem variant="destructive" onSelect={() => setDialog('cancel')}>
                                                    <Ban /> Cancel order
                                                </DropdownMenuItem>
                                            </>
                                        )}
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            ) : null}
                        </>
                    }
                />

                <Progress order={order} />

                <div className="grid items-start gap-6 lg:grid-cols-[1fr_20rem]">
                    <div className="flex min-w-0 flex-col gap-6">
                        <Section
                            title={
                                <span className="flex items-center gap-2">
                                    Items <StatusBadge value={cancelled ? 'cancelled' : order.fulfillment_status} />
                                </span>
                            }
                        >
                            <ul className="-mx-1 divide-y">
                                {order.items.map((i) => (
                                    <li key={i.id} className="flex items-center gap-3 px-1 py-3">
                                        <Thumb src={i.image_url} className="size-12" fallback={<ImageIcon className="size-4" />} />
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-semibold">{i.title}</p>
                                            <p className="truncate text-xs text-muted-foreground">{[i.variant_title, i.sku && `SKU ${i.sku}`, `GST ${i.tax_rate}%`].filter(Boolean).join(' · ')}</p>
                                            {(i.fulfilled_quantity > 0 || i.refunded_quantity > 0) && (
                                                <p className="text-xs text-muted-foreground">
                                                    {i.fulfilled_quantity > 0 && `${i.fulfilled_quantity} shipped`}
                                                    {i.fulfilled_quantity > 0 && i.refunded_quantity > 0 && ' · '}
                                                    {i.refunded_quantity > 0 && `${i.refunded_quantity} refunded`}
                                                </p>
                                            )}
                                        </div>
                                        <div className="text-right text-sm tabular-nums">
                                            <p className="font-semibold">{formatMoney(i.total)}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {i.quantity} × {formatMoney(i.price)}
                                            </p>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                            {order.fulfillments.length > 0 && (
                                <div className="mt-3 space-y-2 border-t pt-3">
                                    {order.fulfillments.map((f) => (
                                        <p key={f.id} className="flex flex-wrap items-center gap-x-2 text-sm">
                                            <Truck className="size-4 text-muted-foreground" aria-hidden="true" />
                                            <span>Shipped {formatDate(f.shipped_at)}</span>
                                            {f.tracking_company && <span className="text-muted-foreground">via {f.tracking_company}</span>}
                                            {f.tracking_number &&
                                                (f.tracking_url ? (
                                                    <a href={f.tracking_url} target="_blank" rel="noreferrer" className="font-mono text-brand underline">
                                                        {f.tracking_number}
                                                    </a>
                                                ) : (
                                                    <span className="font-mono">{f.tracking_number}</span>
                                                ))}
                                            {f.delivery_status && f.carrier && (
                                                <StatusBadge value={`ship_${f.delivery_status}`} label={deliveryLabel[f.delivery_status] ?? f.delivery_status} tone={f.delivery_status === 'delivered' ? 'success' : f.delivery_status === 'returned' ? 'danger' : 'info'} />
                                            )}
                                            {f.label_url && (
                                                <a href={f.label_url} target="_blank" rel="noreferrer" className="text-xs text-muted-foreground underline">
                                                    Print label
                                                </a>
                                            )}
                                            {f.delivery_note && <span className="w-full pl-6 text-xs text-muted-foreground">{f.delivery_note}</span>}
                                        </p>
                                    ))}
                                </div>
                            )}
                        </Section>

                        <Section title={<span className="flex items-center gap-2">Payment <StatusBadge value={cancelled && order.payment_status !== 'refunded' ? 'cancelled' : order.payment_status} /></span>}>
                            <dl className="space-y-2 text-sm tabular-nums">
                                <Row label="Subtotal" value={formatMoney(order.subtotal)} />
                                {order.discount_total > 0 && <Row label={`Discount${order.discount_code ? ` (${order.discount_code})` : ''}`} value={`-${formatMoney(order.discount_total)}`} />}
                                <Row label={`Shipping${order.shipping_method ? ` (${order.shipping_method})` : ''}`} value={formatMoney(order.shipping_total)} />
                                {order.cod_fee > 0 && <Row label="COD fee" value={formatMoney(order.cod_fee)} />}
                                <Row label={order.prices_include_tax ? 'Includes GST' : 'GST'} value={formatMoney(order.tax_total)} muted />
                                {order.is_interstate ? (
                                    <Row label="IGST" value={formatMoney(tax.igst)} muted indent />
                                ) : (
                                    <>
                                        <Row label="CGST" value={formatMoney(tax.cgst)} muted indent />
                                        <Row label="SGST" value={formatMoney(tax.sgst)} muted indent />
                                    </>
                                )}
                                <div className="flex justify-between border-t pt-2 font-display text-lg font-semibold">
                                    <dt>Total</dt>
                                    <dd>{formatMoney(order.total)}</dd>
                                </div>
                                {order.refunded_total > 0 && <Row label="Refunded" value={`-${formatMoney(order.refunded_total)}`} />}
                            </dl>
                            <p className="mt-3 text-xs text-muted-foreground">{methodLabel[order.payment_method] ?? order.payment_method}</p>
                        </Section>

                        <Section title="Timeline">
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    noteForm.post(note.url(order.id), { preserveScroll: true, onSuccess: () => noteForm.reset() });
                                }}
                                className="mb-4 flex flex-col gap-2 sm:flex-row"
                            >
                                <Textarea rows={2} aria-label="Add a note" placeholder="Leave a comment (only you see this)" value={noteForm.data.note} onChange={(e) => noteForm.setData('note', e.target.value)} />
                                <Button type="submit" variant="outline" disabled={!noteForm.data.note.trim() || noteForm.processing} className="sm:self-end">
                                    Post
                                </Button>
                            </form>
                            <ol className="space-y-4 border-l pl-4">
                                {order.events.map((ev) => (
                                    <li key={ev.id} className="relative">
                                        <span className="absolute top-1.5 -left-[1.31rem] size-2.5 rounded-full border-2 border-card bg-brand" />
                                        <p className="text-sm">{ev.message}</p>
                                        <p className="text-xs text-muted-foreground">
                                            {formatDate(ev.created_at, true)}
                                            {ev.user && ` · ${ev.user.name}`}
                                        </p>
                                    </li>
                                ))}
                            </ol>
                        </Section>
                    </div>

                    <div className="flex flex-col gap-6">
                        <Section title="Customer">
                            {order.customer ? (
                                <div className="flex items-center gap-3 text-sm">
                                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-ink text-xs font-semibold text-ink-foreground">{initials(order.customer.full_name)}</span>
                                    <div className="min-w-0">
                                        <Link href={showCustomer(order.customer.id)} className="block truncate font-semibold hover:text-brand hover:underline">
                                            {order.customer.full_name}
                                        </Link>
                                        <p className="text-muted-foreground">
                                            {order.customer.orders_count} order{order.customer.orders_count === 1 ? '' : 's'}
                                        </p>
                                    </div>
                                </div>
                            ) : (
                                <p className="text-sm text-muted-foreground">Guest customer</p>
                            )}
                            <div className="mt-3 space-y-1.5 border-t pt-3 text-sm">
                                {order.email && (
                                    <p className="flex items-center justify-between gap-2">
                                        <a href={`mailto:${order.email}`} className="min-w-0 break-all hover:underline">
                                            {order.email}
                                        </a>
                                        <CopyLine text={order.email} label="email" />
                                    </p>
                                )}
                                {order.phone && (
                                    <p className="flex items-center justify-between gap-2">
                                        <a href={`tel:+91${order.phone}`} className="hover:underline">
                                            +91 {order.phone}
                                        </a>
                                        <CopyLine text={order.phone} label="phone number" />
                                    </p>
                                )}
                            </div>
                        </Section>

                        <Section title="Shipping address" actions={addr ? <CopyLine text={addressText} label="address" /> : undefined}>
                            {addr ? (
                                <address className="text-sm leading-relaxed not-italic">
                                    <strong className="font-semibold">{addr.name}</strong>
                                    <br />
                                    {addr.line1}
                                    {addr.line2 && <>, {addr.line2}</>}
                                    <br />
                                    {addr.city}, {addr.state} {addr.pincode}
                                    {addr.phone && (
                                        <>
                                            <br />+91 {addr.phone}
                                        </>
                                    )}
                                </address>
                            ) : (
                                <p className="text-sm text-muted-foreground">No shipping address.</p>
                            )}
                        </Section>

                        {order.notes && (
                            <Section title="Customer note">
                                <p className="text-sm whitespace-pre-line">{order.notes}</p>
                            </Section>
                        )}
                    </div>
                </div>
            </PageContainer>

            {dialog === 'fulfill' && <FulfillDialog order={order} carriers={carriers} open onClose={() => setDialog(null)} />}
            {dialog === 'cancel' && <CancelDialog order={order} reasons={cancelReasons} open onClose={() => setDialog(null)} />}
            {dialog === 'refund' && <RefundDialog order={order} open onClose={() => setDialog(null)} />}
        </>
    );
}

function Row({ label, value, muted, indent }: { label: string; value: string; muted?: boolean; indent?: boolean }) {
    return (
        <div className={`flex justify-between ${muted ? 'text-muted-foreground' : ''} ${indent ? 'pl-4 text-xs' : ''}`}>
            <dt>{label}</dt>
            <dd>{value}</dd>
        </div>
    );
}

OrderShow.layout = {
    breadcrumbs: [
        { title: 'Orders', href: '/orders' },
        { title: 'Order', href: '#' },
    ],
};
