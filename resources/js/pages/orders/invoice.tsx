import { Head } from '@inertiajs/react';
import { Printer } from 'lucide-react';

import { formatDate, formatMoney } from '@/lib/format';

type Item = {
    id: number;
    title: string;
    variant_title: string | null;
    hsn_code: string | null;
    quantity: number;
    price: number;
    discount: number;
    tax_rate: number;
    tax_amount: number;
    total: number;
};

type Address = { name: string; phone?: string | null; line1: string; line2?: string | null; city: string; state: string; pincode: string };

type Props = {
    order: {
        number: number;
        invoice_number: string | null;
        placed_at: string;
        payment_method: string;
        payment_status: string;
        prices_include_tax: boolean;
        is_interstate: boolean;
        subtotal: number;
        discount_total: number;
        shipping_total: number;
        cod_fee: number;
        tax_total: number;
        total: number;
        shipping_address: Address | null;
        billing_address: Address | null;
        email: string | null;
        phone: string | null;
        items: Item[];
    };
    seller: {
        name: string;
        legal_name: string | null;
        gstin: string | null;
        address_line: string | null;
        city: string | null;
        state: string | null;
        pincode: string | null;
        phone: string | null;
    };
    tax: { cgst: number; sgst: number; igst: number };
};

export default function Invoice({ order, seller, tax }: Props) {
    const buyer = order.billing_address ?? order.shipping_address;

    return (
        <>
            <Head title={`Invoice ${order.invoice_number ?? order.number}`} />
            <style>{`@media print { .no-print { display: none !important; } body { background: white !important; } .invoice { box-shadow: none !important; border: 0 !important; } }`}</style>
            <div className="min-h-svh bg-muted/40 p-3 sm:p-8 print:bg-white print:p-0">
                <div className="no-print mx-auto mb-4 flex max-w-3xl justify-end">
                    <button
                        type="button"
                        onClick={() => window.print()}
                        className="inline-flex items-center gap-2 rounded-md bg-brand px-4 py-2 text-sm font-medium text-brand-foreground"
                    >
                        <Printer className="size-4" /> Print or save as PDF
                    </button>
                </div>

                <article className="invoice mx-auto max-w-3xl rounded-xl border bg-white p-5 text-sm text-neutral-900 shadow-sm sm:p-10">
                    <header className="flex flex-wrap items-start justify-between gap-6 border-b pb-6">
                        <div>
                            <h1 className="text-xl font-extrabold">{seller.legal_name || seller.name}</h1>
                            <address className="mt-1 text-xs leading-relaxed text-neutral-600 not-italic">
                                {seller.address_line && <>{seller.address_line}<br /></>}
                                {[seller.city, seller.state, seller.pincode].filter(Boolean).join(', ')}
                                {seller.phone && <><br />Phone: +91 {seller.phone}</>}
                                {seller.gstin && <><br /><strong>GSTIN: {seller.gstin}</strong></>}
                            </address>
                        </div>
                        <div className="text-right">
                            <p className="text-lg font-bold tracking-wide uppercase">{seller.gstin ? 'Tax invoice' : 'Invoice'}</p>
                            <p className="mt-1 text-xs text-neutral-600">
                                No: <strong>{order.invoice_number ?? `#${order.number}`}</strong>
                                <br />
                                Order: #{order.number}
                                <br />
                                Date: {formatDate(order.placed_at)}
                            </p>
                        </div>
                    </header>

                    <section className="grid gap-6 border-b py-6 sm:grid-cols-2">
                        <div>
                            <h2 className="text-xs font-bold tracking-wider text-neutral-500 uppercase">Bill to</h2>
                            {buyer ? (
                                <address className="mt-1 leading-relaxed not-italic">
                                    {buyer.name}
                                    <br />
                                    {buyer.line1}
                                    {buyer.line2 && <>, {buyer.line2}</>}
                                    <br />
                                    {buyer.city}, {buyer.state} {buyer.pincode}
                                </address>
                            ) : (
                                <p className="mt-1 text-neutral-500">{order.email ?? 'Walk-in customer'}</p>
                            )}
                        </div>
                        <div>
                            <h2 className="text-xs font-bold tracking-wider text-neutral-500 uppercase">Place of supply</h2>
                            <p className="mt-1">{order.shipping_address?.state ?? seller.state ?? '-'}</p>
                            <p className="mt-2 text-xs text-neutral-600">
                                Payment: {order.payment_method.toUpperCase()} ({order.payment_status.replace('_', ' ')})
                            </p>
                        </div>
                    </section>

                    <div className="overflow-x-auto">
                        <table className="mt-6 w-full min-w-[34rem] text-left text-xs">
                            <thead>
                                <tr className="border-b-2 border-neutral-800 text-[11px] uppercase">
                                    <th className="py-2 pr-2">Item</th>
                                    <th className="py-2 pr-2">HSN</th>
                                    <th className="py-2 pr-2 text-right">Qty</th>
                                    <th className="py-2 pr-2 text-right">Rate</th>
                                    <th className="py-2 pr-2 text-right">Taxable</th>
                                    <th className="py-2 pr-2 text-right">GST</th>
                                    <th className="py-2 text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                {order.items.map((i) => (
                                    <tr key={i.id} className="border-b align-top">
                                        <td className="py-2 pr-2">
                                            {i.title}
                                            {i.variant_title && <span className="block text-neutral-500">{i.variant_title}</span>}
                                        </td>
                                        <td className="py-2 pr-2">{i.hsn_code ?? '-'}</td>
                                        <td className="py-2 pr-2 text-right">{i.quantity}</td>
                                        <td className="py-2 pr-2 text-right">{formatMoney(i.price)}</td>
                                        <td className="py-2 pr-2 text-right">{formatMoney(i.total - i.tax_amount)}</td>
                                        <td className="py-2 pr-2 text-right">
                                            {formatMoney(i.tax_amount)}
                                            <span className="block text-neutral-500">{i.tax_rate}%</span>
                                        </td>
                                        <td className="py-2 text-right font-medium">{formatMoney(i.total)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    <dl className="mt-6 ml-auto w-full max-w-xs space-y-1.5">
                        <Line label="Items total" value={formatMoney(order.subtotal)} />
                        {order.discount_total > 0 && <Line label="Discount" value={`-${formatMoney(order.discount_total)}`} />}
                        <Line label="Shipping" value={formatMoney(order.shipping_total)} />
                        {order.cod_fee > 0 && <Line label="COD fee" value={formatMoney(order.cod_fee)} />}
                        {order.is_interstate ? (
                            <Line label="IGST" value={formatMoney(tax.igst)} muted />
                        ) : (
                            <>
                                <Line label="CGST" value={formatMoney(tax.cgst)} muted />
                                <Line label="SGST" value={formatMoney(tax.sgst)} muted />
                            </>
                        )}
                        <div className="flex justify-between border-t-2 border-neutral-800 pt-2 text-base font-extrabold">
                            <dt>Total</dt>
                            <dd>{formatMoney(order.total)}</dd>
                        </div>
                        <p className="text-right text-[11px] text-neutral-500">{order.prices_include_tax ? 'Prices include GST' : 'GST added to prices'}</p>
                    </dl>

                    <footer className="mt-10 border-t pt-4 text-center text-[11px] text-neutral-500">
                        This is a computer-generated invoice and does not require a signature.
                    </footer>
                </article>
            </div>
        </>
    );
}

function Line({ label, value, muted }: { label: string; value: string; muted?: boolean }) {
    return (
        <div className={`flex justify-between ${muted ? 'text-neutral-500' : ''}`}>
            <dt>{label}</dt>
            <dd>{value}</dd>
        </div>
    );
}
