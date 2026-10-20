import { Head, router } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import { useState } from 'react';

import { PageContainer, PageHeader } from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type Props = {
    count: number;
    store: string;
    tables: { name: string; qr: string }[];
};

/** One QR code per table, ready to print. Scanning it opens the menu already set to dine-in at that table. */
export default function Tables({ count, store, tables }: Props) {
    const [value, setValue] = useState(String(count));

    return (
        <>
            <Head title="Table QR codes" />
            <style>{`@media print { .no-print { display: none !important; } body { background: #fff !important; } }`}</style>
            <PageContainer>
                <div className="no-print grid gap-4">
                    <PageHeader title="Table QR codes" description="Print these and put one on each table. Customers scan, order and watch their food arrive, with no app to install." />
                    <form
                        className="flex flex-wrap items-end gap-3"
                        onSubmit={(e) => {
                            e.preventDefault();
                            router.get(
                                '/restaurant/tables',
                                {
                                    count: Math.max(1, Math.min(60, Number(value) || 1)),
                                },
                                { preserveState: true },
                            );
                        }}
                    >
                        <label className="grid gap-1 text-sm font-medium">
                            How many tables (1 to 60)
                            <Input type="number" min={1} max={60} value={value} onChange={(e) => setValue(e.target.value)} className="w-32" />
                        </label>
                        <Button type="submit" variant="outline">
                            Update
                        </Button>
                        <Button type="button" onClick={() => window.print()}>
                            <Printer /> Print
                        </Button>
                    </form>
                </div>

                <ul className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 print:grid-cols-3">
                    {tables.map((t) => (
                        <li key={t.name} className="break-inside-avoid rounded-xl border bg-white p-4 text-center text-black">
                            <img src={t.qr} alt={`QR code for table ${t.name}`} className="mx-auto size-40" />
                            <p className="mt-2 text-lg font-bold">Table {t.name}</p>
                            <p className="text-xs text-neutral-600">Scan to order · {store}</p>
                        </li>
                    ))}
                </ul>
            </PageContainer>
        </>
    );
}

Tables.layout = {
    breadcrumbs: [
        { title: 'Restaurant', href: '/restaurant' },
        { title: 'Table QR codes', href: '/restaurant/tables' },
    ],
};
