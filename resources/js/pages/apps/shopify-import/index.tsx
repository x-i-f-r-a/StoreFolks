import { Head, Link, router, useForm } from '@inertiajs/react';
import { CircleAlert, CircleCheck, Loader2, PackageOpen } from 'lucide-react';
import { useEffect, useState } from 'react';

import { PageContainer, PageHeader, Section } from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { index as appsIndex } from '@/routes/apps';
import { start, status as statusRoute } from '@/routes/shopify-import';

type Counts = { created: number; updated: number; skipped: number; seen: number };
type Run = {
    id: number;
    status: 'queued' | 'running' | 'done' | 'failed';
    steps: string[];
    current: string | null;
    progress: Record<string, Counts>;
    warnings: string[];
    error: string | null;
    finishedAt: string | null;
};

const labels: Record<string, [string, string]> = {
    products: ['Products', 'With variants, prices, stock, pictures and your Shopify collections as categories.'],
    customers: ['Customers', 'Names, emails, phone numbers, tags and their default address.'],
    orders: ['Past orders', 'Kept as history: no emails go out, no stock changes, and they get our own order numbers in the order they were placed.'],
};

function Progress({ run }: { run: Run }) {
    const active = run.status === 'queued' || run.status === 'running';

    return (
        <div role="status" aria-live="polite" className="grid gap-3 text-sm">
            <p className="flex items-center gap-2 font-semibold">
                {active ? <Loader2 className="size-4 animate-spin" aria-hidden="true" /> : run.status === 'done' ? <CircleCheck className="size-4 text-success" aria-hidden="true" /> : <CircleAlert className="size-4 text-destructive" aria-hidden="true" />}
                {run.status === 'queued' && 'Waiting to start…'}
                {run.status === 'running' && `Importing ${labels[run.current ?? '']?.[0].toLowerCase() ?? ''}…`}
                {run.status === 'done' && 'Finished'}
                {run.status === 'failed' && 'The import did not run'}
            </p>
            <ul className="divide-y rounded-xl border">
                {run.steps.map((s) => {
                    const c = run.progress[s];

                    return (
                        <li key={s} className="flex flex-wrap items-center justify-between gap-2 p-3">
                            <span className="font-medium">{labels[s]?.[0]}</span>
                            <span className="text-muted-foreground tabular-nums">
                                {c ? `${c.created} added${c.updated ? `, ${c.updated} updated` : ''}${c.skipped ? `, ${c.skipped} skipped` : ''}` : run.current === s ? 'Working…' : active ? 'Waiting' : '—'}
                            </span>
                        </li>
                    );
                })}
            </ul>
            {run.error && <p role="alert" className="rounded-lg bg-destructive-soft p-3 whitespace-pre-line text-destructive">{run.error}</p>}
            {run.warnings.length > 0 && (
                <details className="rounded-lg bg-warning-soft p-3">
                    <summary className="cursor-pointer font-semibold text-warning">{run.warnings.length} note{run.warnings.length === 1 ? '' : 's'} about what was changed or skipped</summary>
                    <ul className="mt-2 list-disc space-y-1 pl-5">
                        {run.warnings.map((w, i) => (
                            <li key={i}>{w}</li>
                        ))}
                    </ul>
                </details>
            )}
            {run.status === 'done' && run.steps.includes('products') && <p className="text-muted-foreground">Product pictures download in the background and appear over the next few minutes.</p>}
        </div>
    );
}

export default function ShopifyImport({ connected, domain, run: initial }: { connected: boolean; domain: string; run: Run | null }) {
    const [run, setRun] = useState<Run | null>(initial);
    const form = useForm<{ steps: string[]; update_existing: boolean }>({ steps: ['products', 'customers', 'orders'], update_existing: false });
    const active = run?.status === 'queued' || run?.status === 'running';
    const err = (form.errors as Record<string, string>).steps;

    useEffect(() => setRun(initial), [initial]);

    // While an import runs, look at its progress every few seconds.
    useEffect(() => {
        if (!active) return;

        const timer = setInterval(async () => {
            try {
                const res = await fetch(statusRoute.url(), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                res.ok && setRun(await res.json());
            } catch {
                /* try again on the next tick */
            }
        }, 3000);

        return () => clearInterval(timer);
    }, [active]);

    const toggle = (step: string, on: boolean) => form.setData('steps', on ? [...form.data.steps, step] : form.data.steps.filter((s) => s !== step));

    return (
        <>
            <Head title="Import from Shopify" />
            <PageContainer narrow>
                <PageHeader eyebrow="Tools" title="Import from Shopify" description="Bring your products, customers and past orders across. Nothing is changed in Shopify." />

                {!connected ? (
                    <Section title="Connect your Shopify store" description="Add your store address and an access token first.">
                        <ol className="list-decimal space-y-2 pl-5 text-sm">
                            <li>In Shopify, go to Settings, then Apps and sales channels, then Develop apps, and create an app.</li>
                            <li>Give it read access to products, customers and orders. Add read all orders if you want more than the last 60 days of orders.</li>
                            <li>Install it and copy the Admin API access token (it starts with shpat_). If you made the app in Shopify's Dev Dashboard, copy its client ID and secret instead.</li>
                            <li>Paste them into the settings of this app.</li>
                        </ol>
                        <Button asChild className="mt-4">
                            <Link href={appsIndex.url()}>Open app settings</Link>
                        </Button>
                    </Section>
                ) : (
                    <Section title="What to bring over" description={`From ${domain}. Running it again only adds what is missing.`}>
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                form.post(start.url(), { preserveScroll: true, onSuccess: () => router.reload({ only: ['run'] }) });
                            }}
                            className="grid gap-4"
                        >
                            {Object.entries(labels).map(([step, [title, hint]]) => (
                                <label key={step} className="flex items-start gap-3 text-sm">
                                    <Checkbox className="mt-0.5" checked={form.data.steps.includes(step)} onCheckedChange={(c) => toggle(step, c === true)} disabled={active} />
                                    <span>
                                        <span className="font-semibold">{title}</span>
                                        <span className="block text-muted-foreground">{hint}</span>
                                    </span>
                                </label>
                            ))}
                            <label className="flex items-start gap-3 text-sm">
                                <Checkbox className="mt-0.5" checked={form.data.update_existing} onCheckedChange={(c) => form.setData('update_existing', c === true)} disabled={active} />
                                <span>
                                    <span className="font-semibold">Update items that already exist here</span>
                                    <span className="block text-muted-foreground">Off: products and customers you already have are left as they are.</span>
                                </span>
                            </label>
                            {err && (
                                <p role="alert" className="text-sm text-destructive">
                                    {err}
                                </p>
                            )}
                            <div>
                                <Button type="submit" disabled={form.processing || active || form.data.steps.length === 0}>
                                    <PackageOpen /> {run && !active ? 'Run the import again' : 'Start the import'}
                                </Button>
                            </div>
                        </form>
                    </Section>
                )}

                {run && (
                    <Section title="Progress">
                        <Progress run={run} />
                    </Section>
                )}
            </PageContainer>
        </>
    );
}
