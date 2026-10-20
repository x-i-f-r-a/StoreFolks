import { Head, useForm } from '@inertiajs/react';
import { Download, FileSpreadsheet, Loader2, Upload } from 'lucide-react';
import { useRef } from 'react';

import { EmptyState } from '@/components/admin/empty-state';
import { Section } from '@/components/admin/page-header';
import { Pagination } from '@/components/admin/pagination';
import type { Paginated } from '@/components/admin/pagination';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { formatDate } from '@/lib/format';
import { download } from '@/routes/export';
import { sample, store } from '@/routes/import';

type HistoryRow = {
    id: number;
    type: string;
    filename: string;
    created_count: number;
    updated_count: number;
    skipped_count: number;
    errors: string[] | null;
    created_at: string;
};

const exportsList = [
    ['products', 'Products', 'Titles, variants, prices, stock, images, SEO, GST. Shopify compatible.'],
    ['customers', 'Customers', 'Contact details, default address, order totals.'],
    ['orders', 'Orders', 'One row per item with payment, tax and shipping details.'],
    ['inventory', 'Inventory', 'SKU and quantity for every variant.'],
    ['discounts', 'Discounts', 'Codes, values, limits and dates.'],
    ['subscribers', 'Newsletter subscribers', 'Emails collected from your store newsletter forms.'],
];

const importsList = [
    {
        type: 'products',
        title: 'Products',
        text: 'Use a Shopify product export as is, or start from our sample. Rows with the same Handle become variants of one product. Images are fetched from the Image Src links in the background.',
        updatable: true,
    },
    {
        type: 'customers',
        title: 'Customers',
        text: 'Matches existing customers by email or mobile number and updates them. Phone numbers must be valid Indian mobiles.',
        updatable: false,
    },
    {
        type: 'inventory',
        title: 'Inventory',
        text: 'Set stock for many products at once. Needs a SKU and Quantity column. Every change is logged.',
        updatable: false,
    },
];

function ImportCard({ type, title, text, updatable }: (typeof importsList)[number]) {
    const input = useRef<HTMLInputElement>(null);
    const form = useForm<{ file: File | null; update_existing: boolean }>({ file: null, update_existing: false });

    return (
        <div className="rounded-xl border p-4">
            <div className="flex items-start justify-between gap-3">
                <div>
                    <h3 className="font-semibold">{title}</h3>
                    <p className="mt-1 text-sm text-muted-foreground">{text}</p>
                </div>
                <Button asChild variant="ghost" size="sm" className="shrink-0">
                    <a href={sample.url(type)}>
                        <FileSpreadsheet /> Sample
                    </a>
                </Button>
            </div>

            <form
                className="mt-4 grid gap-3"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post(store.url(type), {
                        forceFormData: true,
                        preserveScroll: true,
                        onSuccess: () => {
                            form.reset();

                            if (input.current) {
                                input.current.value = '';
                            }
                        },
                    });
                }}
            >
                <input
                    ref={input}
                    type="file"
                    accept=".csv,text/csv"
                    aria-label={`${title} CSV file`}
                    onChange={(e) => form.setData('file', e.target.files?.[0] ?? null)}
                    className="block w-full cursor-pointer rounded-md border border-input bg-background text-sm file:mr-3 file:cursor-pointer file:border-0 file:bg-muted file:px-3 file:py-2 file:text-sm file:font-medium"
                />
                {form.errors.file && <p className="text-sm text-destructive">{form.errors.file}</p>}
                {updatable && (
                    <label className="flex items-center gap-2 text-sm">
                        <Checkbox checked={form.data.update_existing} onCheckedChange={(c) => form.setData('update_existing', c === true)} />
                        Update products that already exist (matched by Handle)
                    </label>
                )}
                <Button type="submit" disabled={!form.data.file || form.processing} className="w-fit">
                    {form.processing ? <Loader2 className="animate-spin" /> : <Upload />}
                    Import {title.toLowerCase()}
                </Button>
            </form>
        </div>
    );
}

export default function ImportExport({ history: page }: { history: Paginated<HistoryRow> }) {
    const history = page.data;
    return (
        <>
            <Head title="Import and export" />
            <div className="space-y-6">
                <Section split title="Export" description="Download your data as CSV. Opens in Excel and Google Sheets.">
                    <ul className="divide-y rounded-xl border">
                        {exportsList.map(([type, name, text]) => (
                            <li key={type} className="flex items-center gap-3 p-3">
                                <div className="min-w-0 flex-1">
                                    <p className="font-semibold">{name}</p>
                                    <p className="text-sm text-muted-foreground">{text}</p>
                                </div>
                                <Button asChild variant="outline" size="sm">
                                    <a href={download.url(type)}>
                                        <Download /> CSV
                                    </a>
                                </Button>
                            </li>
                        ))}
                    </ul>
                </Section>

                <Section split title="Import" description="Moving from Shopify or a spreadsheet? Upload a CSV, up to 5,000 rows and 5 MB.">
                    <div className="grid gap-4">
                        {importsList.map((i) => (
                            <ImportCard key={i.type} {...i} />
                        ))}
                    </div>
                </Section>

                <Section split title="Recent imports" description="The latest imports and what happened to each row.">
                    {history.length === 0 ? (
                        <EmptyState compact icon={FileSpreadsheet} title="Nothing imported yet" description="Imports you run will be listed here." />
                    ) : (
                        <ul className="divide-y rounded-xl border">
                            {history.map((h) => (
                                <li key={h.id} className="p-3 text-sm">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <span className="font-semibold capitalize">
                                            {h.type} <span className="font-normal text-muted-foreground">· {h.filename}</span>
                                        </span>
                                        <span className="text-xs text-muted-foreground">{formatDate(h.created_at, true)}</span>
                                    </div>
                                    <p className="mt-1 text-muted-foreground">
                                        {h.created_count} created · {h.updated_count} updated · {h.skipped_count} skipped
                                    </p>
                                    {h.errors && h.errors.length > 0 && (
                                        <details className="mt-2">
                                            <summary className="cursor-pointer rounded text-warning outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                                {h.errors.length} issue{h.errors.length === 1 ? '' : 's'}
                                            </summary>
                                            <ul className="mt-2 list-disc space-y-1 pl-5 text-xs text-muted-foreground">
                                                {h.errors.map((e, i) => (
                                                    <li key={i}>{e}</li>
                                                ))}
                                            </ul>
                                        </details>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                    <div className="mt-3">
                        <Pagination page={page} />
                    </div>
                </Section>
            </div>
        </>
    );
}
