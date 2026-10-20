import { Head, Link, router } from '@inertiajs/react';
import { Check, Copy, Mail, MapPin, Pencil, Phone, ShoppingBag, Trash2 } from 'lucide-react';

import { EmptyState } from '@/components/admin/empty-state';
import { Hint } from '@/components/admin/hint';
import { PageContainer, PageHeader, Section } from '@/components/admin/page-header';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { useClipboard } from '@/hooks/use-clipboard';
import { formatDate, formatMoney, initials } from '@/lib/format';
import { destroy, edit, index } from '@/routes/customers';
import { show as showOrder } from '@/routes/orders';
import { confirmDialog } from '@/components/admin/confirm';
import { Pagination } from '@/components/admin/pagination';
import type { Paginated } from '@/components/admin/pagination';

type Props = {
    customer: {
        id: number;
        full_name: string;
        email: string | null;
        phone: string | null;
        accepts_marketing: boolean;
        notes: string | null;
        tags: string[] | null;
        orders_count: number;
        total_spent: number;
        created_at: string;
        addresses: { id: number; name: string; line1: string; line2: string | null; city: string; state: string; pincode: string }[];
    };
    orders: Paginated<{
        id: number;
        number: number;
        status: string;
        payment_status: string;
        fulfillment_status: string;
        total: number;
        placed_at: string;
    }>;
};

function CopyButton({ text, label }: { text: string; label: string }) {
    const [copied, copy] = useClipboard();

    return (
        <Hint label={copied === text ? 'Copied' : `Copy ${label}`}>
            <Button type="button" variant="ghost" size="icon-sm" className="size-6" aria-label={`Copy ${label}`} onClick={() => copy(text)}>
                {copied === text ? <Check className="text-success" /> : <Copy />}
            </Button>
        </Hint>
    );
}

export default function CustomerShow({ customer, orders: ordersPage }: Props) {
    const orders = ordersPage.data;

    return (
        <>
            <Head title={customer.full_name} />
            <PageContainer>
                <PageHeader
                    backHref={index.url()}
                    backLabel="All customers"
                    title={
                        <span className="flex items-center gap-3">
                            <span aria-hidden="true" className="flex size-11 shrink-0 items-center justify-center rounded-full bg-ink font-sans text-sm font-semibold text-ink-foreground">
                                {initials(customer.full_name)}
                            </span>
                            {customer.full_name}
                        </span>
                    }
                    description={`Customer since ${formatDate(customer.created_at)}`}
                    actions={
                        <>
                            <Hint label="Delete customer">
                                <Button
                                    variant="outline"
                                    size="icon"
                                    aria-label="Delete customer"
                                    onClick={async () => {
                                        if (await confirmDialog({ title: 'Delete this customer?', description: 'Their past orders are kept, but the customer record and saved addresses are removed.', confirm: 'Delete customer', destructive: true })) {
                                            router.delete(destroy.url(customer.id));
                                        }
                                    }}
                                >
                                    <Trash2 />
                                </Button>
                            </Hint>
                            <Button asChild>
                                <Link href={edit(customer.id)}>
                                    <Pencil /> Edit
                                </Link>
                            </Button>
                        </>
                    }
                />

                <div className="grid gap-6 lg:grid-cols-[1fr_20rem]">
                    <div className="flex min-w-0 flex-col gap-6">
                        <dl className="grid grid-cols-3 gap-3">
                            {[
                                ['Total spent', formatMoney(customer.total_spent)],
                                ['Orders', String(customer.orders_count)],
                                ['Average order', customer.orders_count > 0 ? formatMoney(Math.round(customer.total_spent / customer.orders_count)) : '-'],
                            ].map(([label, value]) => (
                                <div key={label} className="rounded-xl bg-card p-4 shadow-card">
                                    <dt className="text-xs font-medium text-muted-foreground">{label}</dt>
                                    <dd className="mt-1 font-display text-xl font-semibold tabular-nums sm:text-2xl">{value}</dd>
                                </div>
                            ))}
                        </dl>

                        <Section title="Orders">
                            {orders.length === 0 ? (
                                <EmptyState compact icon={ShoppingBag} title="No orders yet" description="Orders this customer places will show up here." />
                            ) : (
                                <ul className="-mx-2 divide-y">
                                    {orders.map((o) => (
                                        <li key={o.id}>
                                            <Link href={showOrder(o.id)} className="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg px-2 py-3 hover:bg-accent/50">
                                                <span className="font-semibold tabular-nums">#{o.number}</span>
                                                <span className="text-xs text-muted-foreground">{formatDate(o.placed_at)}</span>
                                                <span className="ml-auto flex flex-wrap items-center gap-1.5">
                                                    <StatusBadge value={o.payment_status} />
                                                    <StatusBadge value={o.fulfillment_status} />
                                                </span>
                                                <span className="w-full text-sm font-semibold tabular-nums sm:w-auto">{formatMoney(o.total)}</span>
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                            {ordersPage.last_page > 1 && (
                                <div className="mt-4">
                                    <Pagination page={ordersPage} />
                                </div>
                            )}
                        </Section>
                    </div>

                    <div className="flex flex-col gap-6">
                        <Section title="Contact">
                            <ul className="space-y-2 text-sm">
                                <li className="flex items-center gap-2">
                                    <Mail className="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                                    {customer.email ? (
                                        <>
                                            <a href={`mailto:${customer.email}`} className="min-w-0 flex-1 break-all hover:underline">
                                                {customer.email}
                                            </a>
                                            <CopyButton text={customer.email} label="email" />
                                        </>
                                    ) : (
                                        <span className="text-muted-foreground">No email</span>
                                    )}
                                </li>
                                <li className="flex items-center gap-2">
                                    <Phone className="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                                    {customer.phone ? (
                                        <>
                                            <a href={`tel:+91${customer.phone}`} className="flex-1 hover:underline">
                                                +91 {customer.phone}
                                            </a>
                                            <CopyButton text={customer.phone} label="phone number" />
                                        </>
                                    ) : (
                                        <span className="text-muted-foreground">No phone</span>
                                    )}
                                </li>
                            </ul>
                            <p className="mt-3 text-xs text-muted-foreground">
                                {customer.accepts_marketing ? 'Accepts marketing' : 'Does not accept marketing'}
                            </p>
                        </Section>

                        <Section title="Addresses">
                            {customer.addresses.length === 0 ? (
                                <p className="text-sm text-muted-foreground">No saved address.</p>
                            ) : (
                                customer.addresses.map((a) => (
                                    <div key={a.id} className="flex gap-2 text-sm">
                                        <MapPin className="mt-0.5 size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                                        <address className="not-italic">
                                            {a.name}
                                            <br />
                                            {a.line1}
                                            {a.line2 && <>, {a.line2}</>}
                                            <br />
                                            {a.city}, {a.state} {a.pincode}
                                        </address>
                                    </div>
                                ))
                            )}
                        </Section>

                        {(customer.notes || customer.tags?.length) && (
                            <Section title="Notes">
                                {customer.notes && <p className="text-sm whitespace-pre-line">{customer.notes}</p>}
                                {customer.tags && customer.tags.length > 0 && (
                                    <div className="mt-3 flex flex-wrap gap-1.5">
                                        {customer.tags.map((t) => (
                                            <span key={t} className="rounded-full bg-muted px-2.5 py-1 text-xs font-medium shadow-hairline">
                                                {t}
                                            </span>
                                        ))}
                                    </div>
                                )}
                            </Section>
                        )}
                    </div>
                </div>
            </PageContainer>
        </>
    );
}

CustomerShow.layout = {
    breadcrumbs: [
        { title: 'Customers', href: '/customers' },
        { title: 'Customer', href: '#' },
    ],
};
