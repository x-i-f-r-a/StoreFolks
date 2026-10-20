import { Head, router, usePoll } from '@inertiajs/react';
import { Bike, ChefHat, Clock, Armchair, ShoppingBag } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

import { PageContainer, PageHeader } from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import { formatMoney } from '@/lib/format';
import { cn } from '@/lib/utils';

type Ticket = {
    id: number;
    number: number;
    orderId: number;
    type: 'delivery' | 'takeaway' | 'dine_in';
    table: string | null;
    stage: 'new' | 'preparing' | 'ready' | 'done';
    placedAt: string | null;
    note: string | null;
    paid: boolean;
    total: number;
    source: string;
    items: { title: string; variant: string | null; quantity: number }[];
};

type Props = {
    tickets: Ticket[];
    menu: { id: number; title: string; off: boolean }[];
    sound: boolean;
};

const typeInfo = {
    delivery: { label: 'Delivery', icon: Bike },
    takeaway: { label: 'Takeaway', icon: ShoppingBag },
    dine_in: { label: 'Dine-in', icon: Armchair },
};

/** The button that moves a ticket on, worded for what happens next to that kind of order. */
const nextStep: Record<Ticket['type'], Record<string, { to: string; label: string } | undefined>> = {
    delivery: {
        new: { to: 'preparing', label: 'Start cooking' },
        preparing: { to: 'ready', label: 'Out for delivery' },
        ready: { to: 'done', label: 'Mark delivered' },
    },
    takeaway: {
        new: { to: 'preparing', label: 'Start cooking' },
        preparing: { to: 'ready', label: 'Ready to collect' },
        ready: { to: 'done', label: 'Mark collected' },
    },
    dine_in: {
        new: { to: 'preparing', label: 'Start cooking' },
        preparing: { to: 'ready', label: 'Send to table' },
        ready: { to: 'done', label: 'Mark served' },
    },
};

const columns = [
    { stage: 'new', title: 'New' },
    { stage: 'preparing', title: 'Cooking' },
    { stage: 'ready', title: 'Ready' },
] as const;

function minutesSince(iso: string | null, now: number) {
    return iso ? Math.max(0, Math.floor((now - new Date(iso).getTime()) / 60000)) : 0;
}

/** Orders to cook, as columns. Refreshes by itself, and beeps when something new arrives. */
export default function Kitchen({ tickets, menu, sound }: Props) {
    usePoll(10000, { only: ['tickets', 'menu'] });

    const [now, setNow] = useState(() => Date.now());
    const seen = useRef<number | null>(null);

    useEffect(() => {
        const id = setInterval(() => setNow(Date.now()), 30000);

        return () => clearInterval(id);
    }, []);

    const fresh = tickets.filter((t) => t.stage === 'new').length;

    useEffect(() => {
        if (sound && seen.current !== null && fresh > seen.current) {
            try {
                const ctx = new AudioContext();
                const osc = ctx.createOscillator();
                osc.connect(ctx.destination);
                osc.frequency.value = 880;
                osc.start();
                osc.stop(ctx.currentTime + 0.25);
            } catch {
                // No audio allowed yet (the browser wants a click first): the card still appears.
            }
        }

        seen.current = fresh;
    }, [fresh, sound]);

    const move = (t: Ticket, stage: string) => router.post(`/kitchen/${t.id}`, { stage }, { preserveScroll: true });
    const done = tickets.filter((t) => t.stage === 'done');

    return (
        <>
            <Head title="Kitchen" />
            <PageContainer>
                <PageHeader title="Kitchen" description={`${tickets.length - done.length} open order${tickets.length - done.length === 1 ? '' : 's'}. This page refreshes by itself.`} />

                <div className="grid gap-4 lg:grid-cols-3">
                    {columns.map((c) => {
                        const list = tickets.filter((t) => t.stage === c.stage);

                        return (
                            <section key={c.stage} aria-label={c.title} className="min-w-0 rounded-xl bg-muted/50 p-3">
                                <h2 className="mb-3 flex items-center gap-2 text-sm font-semibold">
                                    {c.title} <span className="rounded-full bg-background px-2 py-0.5 text-xs tabular-nums">{list.length}</span>
                                </h2>
                                <ul className="grid gap-3">
                                    {list.length === 0 && <li className="rounded-lg border border-dashed py-8 text-center text-sm text-muted-foreground">Nothing here.</li>}
                                    {list.map((t) => {
                                        const Icon = typeInfo[t.type].icon;
                                        const wait = minutesSince(t.placedAt, now);
                                        const step = nextStep[t.type][t.stage];

                                        return (
                                            <li key={t.id} className={cn('min-w-0 rounded-xl border bg-card p-4 shadow-card', t.stage === 'new' && wait >= 10 && 'border-warning')}>
                                                <div className="flex items-center justify-between gap-2">
                                                    <span className="text-xl font-bold">#{t.number}</span>
                                                    <span className={cn('inline-flex items-center gap-1 text-sm whitespace-nowrap tabular-nums', wait >= 10 ? 'font-semibold text-warning' : 'text-muted-foreground')}>
                                                        <Clock className="size-4" aria-hidden="true" /> {wait} min
                                                    </span>
                                                </div>
                                                <span className="mt-1.5 inline-flex items-center gap-1.5 rounded-full bg-muted px-2.5 py-1 text-sm font-medium">
                                                    <Icon className="size-4" aria-hidden="true" /> {typeInfo[t.type].label}
                                                    {t.table ? ` · Table ${t.table}` : ''}
                                                </span>
                                                <ul className="my-3 grid gap-1 text-base">
                                                    {t.items.map((i, idx) => (
                                                        <li key={idx}>
                                                            <span className="font-bold tabular-nums">{i.quantity} ×</span> {i.title}
                                                            {i.variant ? <span className="text-muted-foreground"> ({i.variant})</span> : null}
                                                        </li>
                                                    ))}
                                                </ul>
                                                {t.note && <p className="mb-3 rounded-md bg-warning-soft px-2.5 py-1.5 text-sm">{t.note}</p>}
                                                <div className="grid gap-2">
                                                    <span className="text-sm text-muted-foreground">
                                                        {formatMoney(t.total)} · {t.paid ? 'paid' : t.source === 'pos' ? 'tab open' : 'pay on delivery or pickup'}
                                                    </span>
                                                    {step && (
                                                        <Button size="lg" className="h-12 w-full text-base" onClick={() => move(t, step.to)}>
                                                            {step.label}
                                                        </Button>
                                                    )}
                                                </div>
                                            </li>
                                        );
                                    })}
                                </ul>
                            </section>
                        );
                    })}
                </div>

                {done.length > 0 && (
                    <section aria-label="Finished in the last hour" className="rounded-xl bg-card p-4 shadow-card">
                        <h2 className="mb-2 font-semibold">Finished in the last hour</h2>
                        <ul className="divide-y text-sm">
                            {done.map((t) => (
                                <li key={t.id} className="flex items-center gap-3 py-2">
                                    <span className="font-medium">#{t.number}</span>
                                    <span className="min-w-0 flex-1 truncate text-muted-foreground">
                                        {typeInfo[t.type].label}
                                        {t.table ? ` · Table ${t.table}` : ''} · {t.items.map((i) => `${i.quantity} × ${i.title}`).join(', ')}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                <section aria-label="Menu availability" className="rounded-xl bg-card p-4 shadow-card">
                    <h2 className="flex items-center gap-2 font-semibold">
                        <ChefHat className="size-4" aria-hidden="true" /> Sold out today
                    </h2>
                    <p className="mt-1 mb-3 text-sm text-muted-foreground">Tap a dish to take it off the menu when it runs out. Tap it again to bring it back. Dishes you took off the menu yourself are not listed here.</p>
                    <ul className="flex flex-wrap gap-2">
                        {menu.map((m) => (
                            <li key={m.id}>
                                <button
                                    type="button"
                                    aria-pressed={m.off}
                                    onClick={() => router.post(`/kitchen/menu/${m.id}`, {}, { preserveScroll: true })}
                                    className={cn('rounded-full border px-4 py-2.5 text-sm font-medium', m.off ? 'border-destructive bg-destructive/10 text-destructive line-through' : 'hover:bg-accent')}
                                >
                                    {m.title}
                                </button>
                            </li>
                        ))}
                    </ul>
                </section>
            </PageContainer>
        </>
    );
}

Kitchen.layout = {
    breadcrumbs: [
        { title: 'Restaurant', href: '/restaurant' },
        { title: 'Kitchen', href: '/kitchen' },
    ],
};
