import { Head } from '@inertiajs/react';
import { Printer } from 'lucide-react';

import { formatDate, formatMoney } from '@/lib/format';

type Props = {
    store: {
        name: string;
        phone: string | null;
        legal_name: string | null;
        gstin: string | null;
        address_line: string | null;
        city: string | null;
        state: string | null;
        pincode: string | null;
    };
    order: {
        number: number;
        placed_at: string;
        notes: string | null;
        payment: string;
        prices_include_tax: boolean;
        subtotal: number;
        discount_total: number;
        tax_total: number;
        total: number;
        items: {
            title: string;
            variant_title: string | null;
            quantity: number;
            total: number;
        }[];
    };
};

/** A narrow bill for a thermal printer (80 mm) or any printer. */
export default function Receipt({ store, order }: Props) {
    const place = [store.address_line, [store.city, store.pincode].filter(Boolean).join(' ')].filter(Boolean).join(', ');

    return (
        <>
            <Head title={`Receipt #${order.number}`} />
            <style>{`@page { size: 80mm auto; margin: 4mm; } @media print { .no-print { display: none !important; } body { background: #fff !important; } }`}</style>
            <div className="min-h-screen bg-neutral-100 py-6 print:bg-white print:py-0">
                <div className="no-print mx-auto mb-4 flex w-[80mm] justify-end">
                    <button type="button" onClick={() => window.print()} className="inline-flex cursor-pointer items-center gap-2 rounded-md bg-black px-3 py-2 text-sm font-medium text-white">
                        <Printer className="size-4" /> Print
                    </button>
                </div>

                <article className="mx-auto w-[80mm] bg-white p-4 font-mono text-[12px] leading-snug text-black shadow print:w-full print:p-0 print:shadow-none">
                    <header className="text-center">
                        <h1 className="text-base font-bold">{store.name}</h1>
                        {store.legal_name && <p>{store.legal_name}</p>}
                        {place && <p>{place}</p>}
                        {store.phone && <p>Ph {store.phone}</p>}
                        {store.gstin && <p>GSTIN {store.gstin}</p>}
                    </header>

                    <hr className="my-2 border-dashed border-black" />
                    <p className="flex justify-between">
                        <span>Bill #{order.number}</span>
                        <span>{formatDate(order.placed_at, true)}</span>
                    </p>
                    {order.notes && <p className="whitespace-pre-line">{order.notes}</p>}
                    <hr className="my-2 border-dashed border-black" />

                    <ul className="grid gap-1">
                        {order.items.map((i, n) => (
                            <li key={n} className="flex justify-between gap-2">
                                <span>
                                    {i.quantity} x {i.title}
                                    {i.variant_title && ` (${i.variant_title})`}
                                </span>
                                <span className="tabular-nums">{formatMoney(i.total)}</span>
                            </li>
                        ))}
                    </ul>

                    <hr className="my-2 border-dashed border-black" />
                    <dl className="grid gap-0.5">
                        <div className="flex justify-between">
                            <dt>Subtotal</dt>
                            <dd className="tabular-nums">{formatMoney(order.subtotal)}</dd>
                        </div>
                        {order.discount_total > 0 && (
                            <div className="flex justify-between">
                                <dt>Discount</dt>
                                <dd className="tabular-nums">-{formatMoney(order.discount_total)}</dd>
                            </div>
                        )}
                        {order.tax_total > 0 && (
                            <div className="flex justify-between">
                                <dt>{order.prices_include_tax ? 'Includes GST' : 'GST'}</dt>
                                <dd className="tabular-nums">{formatMoney(order.tax_total)}</dd>
                            </div>
                        )}
                        <div className="mt-1 flex justify-between text-sm font-bold">
                            <dt>Total</dt>
                            <dd className="tabular-nums">{formatMoney(order.total)}</dd>
                        </div>
                        <div className="flex justify-between">
                            <dt>Paid by</dt>
                            <dd>{order.payment}</dd>
                        </div>
                    </dl>

                    <p className="mt-4 text-center">Thank you. Visit again!</p>
                </article>
            </div>
        </>
    );
}
