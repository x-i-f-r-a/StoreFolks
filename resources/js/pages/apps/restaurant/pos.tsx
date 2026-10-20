import { Head, router, usePage } from '@inertiajs/react';
import { CheckCircle2, Minus, Plus, Printer, Trash2, UtensilsCrossed } from 'lucide-react';
import { useMemo, useState } from 'react';

import { PageContainer, PageHeader } from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatMoney } from '@/lib/format';
import { cn } from '@/lib/utils';

type Variant = {
    id: number;
    title: string | null;
    price: number;
    left: number | null;
};
type Product = {
    id: number;
    title: string;
    image: string | null;
    categoryIds: number[];
    variants: Variant[];
};
type Line = {
    variantId: number;
    title: string;
    price: number;
    quantity: number;
    left: number | null;
};

type Props = {
    categories: { id: number; title: string }[];
    products: Product[];
    types: Record<string, string>;
    payments: Record<string, string>;
    settle: Record<string, string>;
    today: { orders: number; total: number };
    recent: {
        id: number;
        number: number;
        total: number;
        payment_method: string;
        payment_status: string;
        notes: string | null;
        placed_at: string;
    }[];
    tabs: { id: number; number: number; total: number; notes: string | null }[];
    sold: { id: number; number: number; total: number } | null;
};

/** The counter: tap dishes, choose how it is served and paid (or leave a tab open), and the order goes to the kitchen. */
export default function Pos({ categories, products, types, payments, settle, today, recent, tabs, sold }: Props) {
    const errors = usePage().props.errors as Record<string, string>;
    const [category, setCategory] = useState<number | null>(null);
    const [query, setQuery] = useState('');
    const [lines, setLines] = useState<Line[]>([]);
    const [type, setType] = useState('dine_in');
    const [payment, setPayment] = useState('cash');
    const [table, setTable] = useState('');
    const [name, setName] = useState('');
    const [phone, setPhone] = useState('');
    const [busy, setBusy] = useState(false);

    const shown = useMemo(() => products.filter((p) => (category === null || p.categoryIds.includes(category)) && p.title.toLowerCase().includes(query.trim().toLowerCase())), [products, category, query]);
    const total = lines.reduce((s, l) => s + l.price * l.quantity, 0);

    const add = (p: Product, v: Variant) => {
        if (v.left !== null && v.left < 1) return;

        setLines((ls) => {
            const found = ls.find((l) => l.variantId === v.id);

            if (found)
                return ls.map((l) =>
                    l.variantId === v.id
                        ? {
                              ...l,
                              quantity: l.left !== null ? Math.min(l.left, l.quantity + 1) : l.quantity + 1,
                          }
                        : l,
                );

            return [
                ...ls,
                {
                    variantId: v.id,
                    title: v.title ? `${p.title} (${v.title})` : p.title,
                    price: v.price,
                    quantity: 1,
                    left: v.left,
                },
            ];
        });
    };

    const change = (id: number, by: number) =>
        setLines((ls) =>
            ls
                .map((l) =>
                    l.variantId === id
                        ? {
                              ...l,
                              quantity: Math.max(0, Math.min(l.left ?? 99, l.quantity + by)),
                          }
                        : l,
                )
                .filter((l) => l.quantity > 0),
        );

    const place = () =>
        router.post(
            '/pos',
            {
                items: lines.map((l) => ({
                    variant_id: l.variantId,
                    quantity: l.quantity,
                })),
                type,
                payment,
                table: type === 'dine_in' ? table : null,
                name,
                phone,
            },
            {
                preserveScroll: true,
                onStart: () => setBusy(true),
                onFinish: () => setBusy(false),
                onSuccess: () => {
                    setLines([]);
                    setTable('');
                    setName('');
                    setPhone('');
                },
            },
        );

    const firstError = Object.values(errors ?? {})[0];

    return (
        <>
            <Head title="Counter" />
            <PageContainer>
                <PageHeader title="Counter" description={`Today: ${today.orders} order${today.orders === 1 ? '' : 's'}, ${formatMoney(today.total)}`} />

                {sold && (
                    <div role="status" className="flex flex-wrap items-center gap-3 rounded-xl border border-success/30 bg-success-soft px-4 py-3 text-sm">
                        <CheckCircle2 className="size-5 text-success" aria-hidden="true" />
                        <span className="font-medium">
                            Order #{sold.number} sent to the kitchen: {formatMoney(sold.total)}
                        </span>
                        <Button asChild size="sm" variant="outline" className="ml-auto">
                            <a href={`/pos/receipt/${sold.id}`} target="_blank" rel="noreferrer">
                                <Printer /> Print receipt
                            </a>
                        </Button>
                    </div>
                )}

                <div className="grid gap-4 lg:grid-cols-[minmax(0,1fr)_21rem]">
                    <section aria-label="Menu" className="min-w-0 rounded-xl bg-card p-4 shadow-card">
                        <div className="flex flex-wrap items-center gap-2">
                            <div className="flex flex-wrap gap-1.5">
                                {[{ id: null, title: 'All' }, ...categories].map((c) => (
                                    <button
                                        key={String(c.id)}
                                        type="button"
                                        onClick={() => setCategory(c.id)}
                                        className={cn('rounded-full px-3 py-1.5 text-sm font-medium', category === c.id ? 'bg-foreground text-background' : 'bg-muted text-muted-foreground hover:text-foreground')}
                                    >
                                        {c.title}
                                    </button>
                                ))}
                            </div>
                            <Input type="search" aria-label="Search the menu" placeholder="Search" value={query} onChange={(e) => setQuery(e.target.value)} className="ml-auto h-9 w-40" />
                        </div>

                        {products.length === 0 ? (
                            <p className="py-16 text-center text-sm text-muted-foreground">Add your menu items under Products first.</p>
                        ) : (
                            <ul className="mt-4 grid grid-cols-[repeat(auto-fill,minmax(9rem,1fr))] gap-3">
                                {shown.map((p) => {
                                    const single = p.variants.length === 1;
                                    const gone = p.variants.every((v) => v.left !== null && v.left < 1);

                                    return (
                                        <li key={p.id} className={cn('flex flex-col overflow-hidden rounded-xl border bg-background', gone && 'opacity-50')}>
                                            <button type="button" disabled={!single || gone} onClick={() => single && add(p, p.variants[0])} className="text-left disabled:cursor-default">
                                                <span className="block aspect-[4/3] bg-muted">
                                                    {p.image ? (
                                                        <img src={p.image} alt="" className="size-full object-cover" loading="lazy" />
                                                    ) : (
                                                        <span className="flex size-full items-center justify-center text-muted-foreground">
                                                            <UtensilsCrossed className="size-6" />
                                                        </span>
                                                    )}
                                                </span>
                                                <span className="block px-3 pt-2 text-sm leading-snug font-semibold">{p.title}</span>
                                                {single && <span className="block px-3 pb-2.5 text-sm text-muted-foreground tabular-nums">{formatMoney(p.variants[0].price)}</span>}
                                            </button>
                                            {!single && (
                                                <div className="mt-auto flex flex-wrap gap-1.5 px-3 pb-3 pt-1">
                                                    {p.variants.map((v) => (
                                                        <button
                                                            key={v.id}
                                                            type="button"
                                                            onClick={() => add(p, v)}
                                                            disabled={v.left !== null && v.left < 1}
                                                            className="rounded-md border px-2 py-1 text-xs font-medium hover:bg-accent disabled:opacity-40"
                                                        >
                                                            {v.title} · {formatMoney(v.price)}
                                                        </button>
                                                    ))}
                                                </div>
                                            )}
                                            {gone && <span className="px-3 pb-2 text-xs font-medium text-destructive">Sold out</span>}
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                    </section>

                    <aside aria-label="Current order" className="grid h-fit gap-4 rounded-xl bg-card p-4 shadow-card lg:sticky lg:top-20">
                        <h2 className="font-semibold">Current order</h2>

                        {lines.length === 0 ? (
                            <p className="rounded-lg border border-dashed py-8 text-center text-sm text-muted-foreground">Tap a dish to add it.</p>
                        ) : (
                            <ul className="grid gap-2">
                                {lines.map((l) => (
                                    <li key={l.variantId} className="flex items-center gap-2 text-sm">
                                        <span className="min-w-0 flex-1 truncate font-medium">{l.title}</span>
                                        <span className="flex items-center rounded-md border">
                                            <button type="button" aria-label={`One less ${l.title}`} onClick={() => change(l.variantId, -1)} className="p-1.5 hover:bg-accent">
                                                {l.quantity === 1 ? <Trash2 className="size-3.5" /> : <Minus className="size-3.5" />}
                                            </button>
                                            <span className="w-6 text-center tabular-nums">{l.quantity}</span>
                                            <button type="button" aria-label={`One more ${l.title}`} onClick={() => change(l.variantId, 1)} className="p-1.5 hover:bg-accent">
                                                <Plus className="size-3.5" />
                                            </button>
                                        </span>
                                        <span className="w-16 text-right tabular-nums">{formatMoney(l.price * l.quantity)}</span>
                                    </li>
                                ))}
                            </ul>
                        )}

                        <div className="grid gap-3 border-t pt-3">
                            <div className="grid grid-cols-3 gap-1.5" role="radiogroup" aria-label="Order type">
                                {Object.entries(types).map(([k, label]) => (
                                    <button
                                        key={k}
                                        type="button"
                                        role="radio"
                                        aria-checked={type === k}
                                        onClick={() => setType(k)}
                                        className={cn('min-h-11 rounded-md border px-2 py-2.5 text-sm font-semibold', type === k ? 'border-foreground bg-foreground text-background' : 'hover:bg-accent')}
                                    >
                                        {label}
                                    </button>
                                ))}
                            </div>
                            {type === 'dine_in' && <Input aria-label="Table" placeholder="Table (optional)" value={table} maxLength={12} onChange={(e) => setTable(e.target.value)} className="h-9" />}
                            <div className="grid grid-cols-2 gap-2">
                                <Input aria-label="Customer name" placeholder="Name (optional)" value={name} maxLength={60} onChange={(e) => setName(e.target.value)} className="h-9" />
                                <Input aria-label="Customer phone" placeholder="Phone (optional)" inputMode="numeric" maxLength={10} value={phone} onChange={(e) => setPhone(e.target.value.replace(/\D/g, ''))} className="h-9" />
                            </div>
                            <div className="grid grid-cols-4 gap-1.5" role="radiogroup" aria-label="Paid by">
                                {Object.entries(payments).map(([k, label]) => (
                                    <button
                                        key={k}
                                        type="button"
                                        role="radio"
                                        aria-checked={payment === k}
                                        onClick={() => setPayment(k)}
                                        className={cn('min-h-11 rounded-md border px-2 py-2.5 text-sm font-semibold', payment === k ? 'border-brand bg-brand-soft text-brand' : 'hover:bg-accent')}
                                    >
                                        {label}
                                    </button>
                                ))}
                            </div>
                        </div>

                        {firstError && (
                            <p role="alert" className="text-sm text-destructive">
                                {firstError}
                            </p>
                        )}

                        <Button size="lg" disabled={lines.length === 0 || busy} onClick={place}>
                            {payment === 'later' ? `Place order, pay later (${formatMoney(total)})` : `Place order and take ${formatMoney(total)}`}
                        </Button>
                        <p className="-mt-2 text-center text-xs text-muted-foreground">GST is added to the bill where it applies. Pay later keeps a tab open below.</p>
                    </aside>
                </div>

                {tabs.length > 0 && (
                    <section aria-label="Open tabs" className="rounded-xl bg-card p-4 shadow-card">
                        <h2 className="mb-2 font-semibold">Open tabs (not paid yet)</h2>
                        <ul className="divide-y text-sm">
                            {tabs.map((o) => (
                                <li key={o.id} className="flex flex-wrap items-center gap-3 py-2">
                                    <span className="font-medium">#{o.number}</span>
                                    <span className="min-w-0 flex-1 truncate text-muted-foreground">{o.notes?.split('\n')[0]}</span>
                                    <span className="font-semibold tabular-nums">{formatMoney(o.total)}</span>
                                    <span className="flex gap-1.5" role="group" aria-label={`Collect payment for order ${o.number}`}>
                                        {Object.entries(settle).map(([k, label]) => (
                                            <Button
                                                key={k}
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    router.post(
                                                        `/pos/${o.id}/pay`,
                                                        { method: k },
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                {label}
                                            </Button>
                                        ))}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                {recent.length > 0 && (
                    <section aria-label="Recent counter orders" className="rounded-xl bg-card p-4 shadow-card">
                        <h2 className="mb-2 font-semibold">Recent</h2>
                        <ul className="divide-y text-sm">
                            {recent.map((o) => (
                                <li key={o.id} className="flex items-center gap-3 py-2">
                                    <span className="font-medium">#{o.number}</span>
                                    <span className="min-w-0 flex-1 truncate text-muted-foreground">{o.notes?.split('\n')[0]}</span>
                                    <span className="tabular-nums">
                                        {formatMoney(o.total)}
                                        {o.payment_status !== 'paid' && <span className="ml-1.5 text-xs font-medium text-warning">due</span>}
                                    </span>
                                    <a href={`/pos/receipt/${o.id}`} target="_blank" rel="noreferrer" className="font-medium text-brand hover:underline">
                                        Receipt
                                    </a>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </PageContainer>
        </>
    );
}

Pos.layout = {
    breadcrumbs: [
        { title: 'Restaurant', href: '/restaurant' },
        { title: 'Counter', href: '/pos' },
    ],
};
