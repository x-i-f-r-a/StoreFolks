import { Head, Link, useForm } from '@inertiajs/react';
import { Check, Copy, ExternalLink, Rocket, Upload } from 'lucide-react';
import { useState } from 'react';

import { PageContainer, PageHeader, Section } from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/** One link per table. Printed as a QR code on the table, it opens the menu already set to dine-in at that table. */
function TableLinks({ storeUrl }: { storeUrl: string }) {
    const [count, setCount] = useState(10);
    const [copied, setCopied] = useState(false);
    const links = Array.from({ length: Math.min(100, Math.max(1, count)) }, (_, i) => `${storeUrl}/table/${i + 1}`);

    return (
        <Section title="Dine-in tables" description="Print each link as a QR code (any free QR maker works) and stick it on its table. A guest who scans it lands on your menu with their table already chosen.">
            <div className="flex flex-wrap items-end gap-3">
                <div className="grid gap-1.5">
                    <Label htmlFor="tables">How many tables</Label>
                    <Input id="tables" type="number" min={1} max={100} value={count} onChange={(e) => setCount(Number(e.target.value))} className="w-28" />
                </div>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => {
                        void navigator.clipboard?.writeText(links.join('\n'));
                        setCopied(true);
                        setTimeout(() => setCopied(false), 2000);
                    }}
                >
                    <Copy /> {copied ? 'Copied' : 'Copy all links'}
                </Button>
            </div>
            <ul className="mt-3 grid max-h-40 gap-1 overflow-y-auto rounded-lg border bg-muted/30 p-3 font-mono text-xs sm:grid-cols-2">
                {links.map((l) => (
                    <li key={l} className="truncate">
                        {l}
                    </li>
                ))}
            </ul>
        </Section>
    );
}

type Props = {
    form: {
        name: string;
        phone: string | null;
        color: string;
        logo: string | null;
    };
    launched: boolean;
    storeUrl: string;
    steps: {
        products: number;
        categories: number;
        shipping: number;
        payments: string[];
    };
};

const swatches = ['#b4492b', '#c9421d', '#d97706', '#237a3b', '#0f766e', '#1d4ed8', '#7c3aed', '#be185d', '#111111'];

export default function Launch({ form: initial, launched, storeUrl, steps }: Props) {
    const form = useForm<{
        name: string;
        phone: string;
        color: string;
        logo: File | null;
    }>({
        name: initial.name,
        phone: initial.phone ?? '',
        color: initial.color,
        logo: null,
    });
    const preview = form.data.logo ? URL.createObjectURL(form.data.logo) : initial.logo;

    return (
        <>
            <Head title="Launch your restaurant online" />
            <PageContainer narrow>
                <PageHeader
                    title="Launch your restaurant online"
                    description="Add your logo and colour and your online ordering store is live. Add your menu next."
                    actions={
                        launched && (
                            <Button asChild variant="outline">
                                <a href={storeUrl} target="_blank" rel="noreferrer">
                                    <ExternalLink /> View your store
                                </a>
                            </Button>
                        )
                    }
                />

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post('/restaurant', {
                            forceFormData: true,
                            preserveScroll: true,
                        });
                    }}
                    className="grid gap-4"
                >
                    <Section title="Your restaurant" description="Shown on your store, in emails and on receipts.">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-1.5">
                                <Label htmlFor="name">Restaurant name</Label>
                                <Input id="name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} maxLength={60} />
                                {form.errors.name && <p className="text-sm text-destructive">{form.errors.name}</p>}
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="phone">Phone for orders</Label>
                                <Input id="phone" inputMode="numeric" maxLength={10} placeholder="10-digit mobile" value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value.replace(/\D/g, ''))} />
                                {form.errors.phone && <p className="text-sm text-destructive">{form.errors.phone}</p>}
                            </div>
                        </div>
                    </Section>

                    <Section title="Logo and colour" description="Your colour is used for buttons and highlights across the store.">
                        <div className="grid gap-5 sm:grid-cols-2">
                            <div className="grid gap-1.5">
                                <Label>Logo</Label>
                                <label className="flex h-28 cursor-pointer items-center justify-center gap-3 rounded-xl border border-dashed bg-muted/30 text-sm text-muted-foreground hover:bg-muted/50">
                                    {preview ? <img src={preview} alt="Your logo" className="max-h-20 max-w-[60%] object-contain" /> : <Upload className="size-5" />}
                                    <span>{preview ? 'Change logo' : 'Upload a logo (PNG, JPG, SVG, up to 2 MB)'}</span>
                                    <input type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" className="sr-only" onChange={(e) => form.setData('logo', e.target.files?.[0] ?? null)} />
                                </label>
                                {form.errors.logo && <p className="text-sm text-destructive">{form.errors.logo}</p>}
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="color">Brand colour</Label>
                                <div className="flex flex-wrap items-center gap-2">
                                    <input id="color" type="color" value={form.data.color} onChange={(e) => form.setData('color', e.target.value)} className="h-9 w-12 cursor-pointer rounded-md border bg-transparent p-1" />
                                    {swatches.map((c) => (
                                        <button
                                            key={c}
                                            type="button"
                                            aria-label={`Use ${c}`}
                                            onClick={() => form.setData('color', c)}
                                            className="size-7 rounded-full border-2 border-background shadow-hairline ring-offset-2 hover:scale-110 data-[on=true]:ring-2 data-[on=true]:ring-foreground"
                                            data-on={form.data.color === c}
                                            style={{ backgroundColor: c }}
                                        />
                                    ))}
                                </div>
                                <div className="mt-2 flex items-center gap-3 rounded-xl border p-3">
                                    <span
                                        className="rounded-md px-3 py-1.5 text-sm font-semibold"
                                        style={{
                                            backgroundColor: form.data.color,
                                            color: '#fff',
                                        }}
                                    >
                                        Order now
                                    </span>
                                    <span className="text-xs text-muted-foreground">How your buttons will look</span>
                                </div>
                            </div>
                        </div>
                    </Section>

                    <div className="flex justify-end">
                        <Button type="submit" disabled={form.processing}>
                            <Rocket /> {launched ? 'Update my store' : 'Launch my store'}
                        </Button>
                    </div>
                </form>

                <TableLinks storeUrl={storeUrl} />

                <Section title="Then, in this order" description="Your store is live now, but customers need a menu.">
                    <ol className="grid gap-3 text-sm">
                        {[
                            ['Add your menu items', `${steps.products} added`, '/products/create', steps.products > 0],
                            ['Group them into menu sections', `${steps.categories} sections`, '/categories/create', steps.categories > 0],
                            ['Set a delivery charge, or free delivery above an amount', steps.shipping > 0 ? `${steps.shipping} rate${steps.shipping === 1 ? '' : 's'}` : 'Settings, Shipping', '/settings/shipping', steps.shipping > 0],
                            ['Choose how customers pay', steps.payments.length > 0 ? steps.payments.map((p) => p.replace(/-/g, ' ')).join(', ') : 'Store (Apps)', '/apps', steps.payments.length > 0],
                        ].map(([label, hint, href, done]) => (
                            <li key={String(label)} className="flex items-center gap-3">
                                <span className={`flex size-6 shrink-0 items-center justify-center rounded-full border ${done ? 'border-success bg-success-soft text-success' : 'text-transparent'}`}>
                                    <Check className="size-3.5" />
                                </span>
                                <Link href={String(href)} className="font-medium hover:underline">
                                    {label}
                                </Link>
                                <span className="ml-auto text-xs text-muted-foreground">{hint}</span>
                            </li>
                        ))}
                    </ol>
                </Section>
            </PageContainer>
        </>
    );
}

Launch.layout = { breadcrumbs: [{ title: 'Restaurant', href: '/restaurant' }] };
