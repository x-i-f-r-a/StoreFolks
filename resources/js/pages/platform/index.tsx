import { Head, Link, router } from '@inertiajs/react';
import { ExternalLink, FlaskConical, PackageCheck, Power, Store as StoreIcon, UserPlus } from 'lucide-react';

import { confirmDialog } from '@/components/admin/confirm';
import { EmptyState } from '@/components/admin/empty-state';
import { Hint } from '@/components/admin/hint';
import { ListCard, ListToolbar } from '@/components/admin/list';
import { PageContainer, PageHeader, Section } from '@/components/admin/page-header';
import { Pagination } from '@/components/admin/pagination';
import type { Paginated } from '@/components/admin/pagination';
import { FilterTabs, SearchBox } from '@/components/admin/search-filters';
import { StatusBadge } from '@/components/admin/status-badge';
import type { StatusTone } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import { status as merchantStatus } from '@/routes/platform/merchants';
import { status as storeStatus } from '@/routes/platform/stores';

type StoreRef = { name: string; slug: string; status: string; setup?: boolean };
type Props = {
    tab: 'overview' | 'merchants' | 'stores' | 'demos';
    filters: { q: string; status: string | null };
    stats: { accounts: number; newAccounts: number; stores: number; activeStores: number; inSetup: number; demoStores: number; orders: number; developersWaiting: number; submissionsWaiting: number };
    recent?: { name: string; email: string; date: string; store: StoreRef | null }[];
    merchants?: Paginated<{ id: number; name: string; email: string; verified: boolean; disabled: boolean; protected: boolean; date: string; stores: (StoreRef & { id: number; setup: boolean })[] }>;
    demos?: { id: number; name: string; theme: string | null; domain: string; url: string; status: string; products: number; date: string }[];
    stores?: Paginated<{ id: number; name: string; slug: string; domain: string; status: string; setup: boolean; owner: string | null; products: number; orders: number; date: string }>;
};

const label = (status: string, setup: boolean): [string, StatusTone] => (setup ? ['Setting up', 'info'] : status === 'active' ? ['Live', 'success'] : ['Offline', 'danger']);

function Stat({ title, value, note, href }: { title: string; value: number; note?: string; href?: string }) {
    const body = (
        <>
            <p className="text-xs font-medium text-muted-foreground">{title}</p>
            <p className="mt-1 font-display text-3xl font-semibold tabular-nums">{value}</p>
            {note && <p className="mt-0.5 text-xs text-muted-foreground">{note}</p>}
        </>
    );

    return href ? (
        <Link href={href} className="rounded-xl bg-card p-4 shadow-card transition-shadow hover:shadow-pop focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none">
            {body}
        </Link>
    ) : (
        <div className="rounded-xl bg-card p-4 shadow-card">{body}</div>
    );
}

function Toggle({ id, name, status }: { id: number; name: string; status: string }) {
    const live = status === 'active';

    return (
        <Hint label={live ? 'Take offline' : 'Bring back online'}>
            <Button
                size="sm"
                variant="outline"
                onClick={async () => {
                    if (!live || (await confirmDialog({ title: `Take ${name} offline?`, description: 'Shoppers will no longer see the store. Nothing is deleted, and you can bring it back any time.', confirm: 'Take offline', destructive: true }))) {
                        router.patch(storeStatus.url(id), { status: live ? 'suspended' : 'active' }, { preserveScroll: true });
                    }
                }}
            >
                <Power /> {live ? 'Take offline' : 'Bring back'}
            </Button>
        </Hint>
    );
}

/** Turn a merchant's account off or on. Off signs them out, stops them signing in and takes their live stores offline; nothing is deleted. */
function MerchantToggle({ id, name, disabled }: { id: number; name: string; disabled: boolean }) {
    return (
        <Hint label={disabled ? 'Let them sign in again and bring their stores back' : 'Sign them out, stop them signing in and take their stores offline'}>
            <Button
                size="sm"
                variant={disabled ? 'default' : 'outline'}
                onClick={async () => {
                    if (
                        disabled ||
                        (await confirmDialog({
                            title: `Turn off ${name}'s account?`,
                            description: 'They are signed out at once and cannot sign in. Their live stores go offline for shoppers. Nothing is deleted, and you can turn it back on any time.',
                            confirm: 'Turn off account',
                            destructive: true,
                        }))
                    ) {
                        router.patch(merchantStatus.url(id), { status: disabled ? 'enabled' : 'disabled' }, { preserveScroll: true });
                    }
                }}
            >
                <Power /> {disabled ? 'Turn on account' : 'Turn off account'}
            </Button>
        </Hint>
    );
}

export default function Platform({ tab, filters, stats, recent, merchants, stores, demos }: Props) {
    return (
        <>
            <Head title="Control room" />
            <PageContainer>
                <PageHeader title="Control room" description="Who has signed up, which stores are live, and what is waiting for you." />
                <FilterTabs
                    param="tab"
                    current={tab === 'overview' ? null : tab}
                    tabs={[
                        { value: null, label: 'Overview' },
                        { value: 'merchants', label: 'Merchants', count: stats.accounts },
                        { value: 'stores', label: 'Stores', count: stats.stores + stats.inSetup },
                        { value: 'demos', label: 'Demo stores', count: stats.demoStores },
                    ]}
                />

                {tab === 'overview' && (
                    <>
                        <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                            <Stat title="Accounts" value={stats.accounts} note={`${stats.newAccounts} in the last 7 days`} href="/platform?tab=merchants" />
                            <Stat title="Live stores" value={stats.activeStores} note={`${stats.stores} set up, ${stats.inSetup} still setting up`} href="/platform?tab=stores" />
                            <Stat title="Orders on the platform" value={stats.orders} note="Merchants only" />
                            <Stat title="Waiting for you" value={stats.developersWaiting + stats.submissionsWaiting} note={`${stats.developersWaiting} developer requests, ${stats.submissionsWaiting} submissions`} href="/platform/packages" />
                        </div>
                        <p className="flex items-center gap-2 rounded-lg border border-dashed px-4 py-2.5 text-sm text-muted-foreground">
                            <FlaskConical className="size-4 shrink-0" aria-hidden="true" />
                            <span className="flex-1">Everything above is real merchants. Our {stats.demoStores} template demo stores are kept apart.</span>
                            <Link href="/platform?tab=demos" className="font-medium text-brand hover:underline">
                                See demo stores
                            </Link>
                        </p>
                        <Section title="Newest sign-ups">
                            {!recent || recent.length === 0 ? (
                                <EmptyState compact icon={UserPlus} title="No one yet" />
                            ) : (
                                <ul className="divide-y">
                                    {recent.map((u) => {
                                        const [text, tone] = u.store ? label(u.store.status, !!u.store.setup) : ['No store yet', 'neutral' as StatusTone];

                                        return (
                                            <li key={u.email} className="flex flex-wrap items-center gap-x-4 gap-y-1 py-3 first:pt-0 last:pb-0">
                                                <div className="min-w-0 flex-1">
                                                    <p className="font-semibold">{u.name}</p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {u.email} · {formatDate(u.date, true)}
                                                    </p>
                                                </div>
                                                <span className="text-sm text-muted-foreground">{u.store?.name ?? ''}</span>
                                                <StatusBadge value={`s_${text}`} label={text} tone={tone} />
                                            </li>
                                        );
                                    })}
                                </ul>
                            )}
                        </Section>
                        {(stats.developersWaiting > 0 || stats.submissionsWaiting > 0) && (
                            <Section>
                                <p className="flex flex-wrap items-center gap-3 text-sm">
                                    <PackageCheck className="size-5 text-warning" aria-hidden="true" />
                                    <span className="flex-1">
                                        {stats.developersWaiting} developer request{stats.developersWaiting === 1 ? '' : 's'} and {stats.submissionsWaiting} submission{stats.submissionsWaiting === 1 ? '' : 's'} waiting.
                                    </span>
                                    <Button asChild size="sm">
                                        <Link href="/platform/packages">Open developer review</Link>
                                    </Button>
                                </p>
                            </Section>
                        )}
                    </>
                )}

                {tab === 'merchants' && merchants && (
                    <ListCard>
                        <ListToolbar>
                            <SearchBox value={filters.q} extra={{ tab: 'merchants' }} placeholder="Search name or email" />
                        </ListToolbar>
                        {merchants.data.length === 0 ? (
                            <EmptyState compact icon={UserPlus} title="No one matches" />
                        ) : (
                            <ul>
                                {merchants.data.map((m) => (
                                    <li key={m.id} className="flex flex-wrap items-start gap-x-4 gap-y-2 border-b px-4 py-3 last:border-b-0">
                                        <div className="min-w-0 flex-1 basis-56">
                                            <p className="flex flex-wrap items-center gap-2 font-semibold">
                                                {m.name} {m.disabled && <StatusBadge value="account_off" label="Account off" tone="danger" />}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {m.email}
                                                {!m.verified && ' · email not confirmed'} · joined {formatDate(m.date)}
                                            </p>
                                        </div>
                                        <div className="flex flex-1 basis-56 flex-col gap-1.5">
                                            {!m.protected && (
                                                <div>
                                                    <MerchantToggle id={m.id} name={m.name} disabled={m.disabled} />
                                                </div>
                                            )}
                                            {m.stores.length === 0 ? (
                                                <span className="text-sm text-muted-foreground">No store yet</span>
                                            ) : (
                                                m.stores.map((s) => {
                                                    const [text, tone] = label(s.status, s.setup);

                                                    return (
                                                        <div key={s.id} className="flex items-center gap-2 text-sm">
                                                            <StoreIcon className="size-4 text-muted-foreground" aria-hidden="true" />
                                                            <span className="min-w-0 flex-1 truncate">{s.name}</span>
                                                            <StatusBadge value={`s_${text}`} label={text} tone={tone} />
                                                            {!s.setup && <Toggle id={s.id} name={s.name} status={s.status} />}
                                                        </div>
                                                    );
                                                })
                                            )}
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                        {merchants.last_page > 1 && (
                            <div className="border-t p-4">
                                <Pagination page={merchants} />
                            </div>
                        )}
                    </ListCard>
                )}

                {tab === 'demos' && demos && (
                    <ListCard>
                        <div className="border-b px-4 py-3 text-sm text-muted-foreground">
                            One live demo store per template, built by us with sample products and photos. They are read-only for visitors, hidden from search engines, and not counted anywhere else here. Rebuild them with{' '}
                            <code className="rounded bg-muted px-1.5 py-0.5 text-xs">php artisan storefolks:demo-stores --fresh</code>.
                        </div>
                        {demos.length === 0 ? (
                            <EmptyState compact icon={FlaskConical} title="No demo stores yet" description="Run php artisan storefolks:demo-stores to build one for every template." />
                        ) : (
                            <ul>
                                {demos.map((d) => {
                                    const [text, tone] = label(d.status, false);

                                    return (
                                        <li key={d.id} className="flex flex-wrap items-center gap-x-4 gap-y-2 border-b px-4 py-3 last:border-b-0">
                                            <div className="min-w-0 flex-1 basis-56">
                                                <p className="flex flex-wrap items-center gap-2 font-semibold">
                                                    {d.name} <StatusBadge value="demo" label="Demo" tone="info" /> <StatusBadge value={`s_${text}`} label={text} tone={tone} />
                                                </p>
                                                <p className="truncate text-xs text-muted-foreground">
                                                    {d.domain} · template {d.theme ?? 'unknown'} · refreshed {formatDate(d.date)}
                                                </p>
                                            </div>
                                            <p className="text-sm text-muted-foreground tabular-nums">
                                                {d.products} product{d.products === 1 ? '' : 's'}
                                            </p>
                                            <Button asChild size="sm" variant="outline">
                                                <a href={d.url} target="_blank" rel="noopener noreferrer">
                                                    <ExternalLink /> Open demo
                                                </a>
                                            </Button>
                                            <Toggle id={d.id} name={d.name} status={d.status} />
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                    </ListCard>
                )}

                {tab === 'stores' && stores && (
                    <ListCard>
                        <ListToolbar>
                            <FilterTabs
                                param="status"
                                current={filters.status}
                                extra={{ tab: 'stores', q: filters.q }}
                                tabs={[
                                    { value: null, label: 'All' },
                                    { value: 'active', label: 'Live' },
                                    { value: 'suspended', label: 'Offline' },
                                    { value: 'setup', label: 'Setting up' },
                                ]}
                            />
                            <div className="flex-1 sm:flex sm:justify-end">
                                <SearchBox value={filters.q} extra={{ tab: 'stores', status: filters.status }} placeholder="Search store or owner" />
                            </div>
                        </ListToolbar>
                        {stores.data.length === 0 ? (
                            <EmptyState compact icon={StoreIcon} title="No stores match" />
                        ) : (
                            <ul>
                                {stores.data.map((s) => {
                                    const [text, tone] = label(s.status, s.setup);

                                    return (
                                        <li key={s.id} className="flex flex-wrap items-center gap-x-4 gap-y-2 border-b px-4 py-3 last:border-b-0">
                                            <div className="min-w-0 flex-1 basis-56">
                                                <p className="flex flex-wrap items-center gap-2 font-semibold">
                                                    {s.name} <StatusBadge value={`s_${text}`} label={text} tone={tone} />
                                                </p>
                                                <p className="truncate text-xs text-muted-foreground">
                                                    {s.domain} · {s.owner ?? 'No owner'} · created {formatDate(s.date)}
                                                </p>
                                            </div>
                                            <p className="text-sm text-muted-foreground tabular-nums">
                                                {s.products} product{s.products === 1 ? '' : 's'} · {s.orders} order{s.orders === 1 ? '' : 's'}
                                            </p>
                                            {!s.setup && <Toggle id={s.id} name={s.name} status={s.status} />}
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                        {stores.last_page > 1 && (
                            <div className="border-t p-4">
                                <Pagination page={stores} />
                            </div>
                        )}
                    </ListCard>
                )}
            </PageContainer>
        </>
    );
}

Platform.layout = { breadcrumbs: [{ title: 'Control room', href: '/platform' }] };
