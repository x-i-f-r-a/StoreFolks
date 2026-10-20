import { Link, router } from '@inertiajs/react';
import { Gift, LayoutDashboard, LogOut, MapPin, Package, UserRound } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';

import { Container, cx, Heading } from '../../components/ui';
import { useStorefront } from '../../renderer/StorefrontContext';
import type { AccountContext, BlockProps } from '../../types';
import type { AccountAreaProps } from './index';
import { AccountView } from './views';

type Item = { key: string; label: string; href: string; icon: LucideIcon; views: AccountContext['view'][] };

const items: Item[] = [
    { key: 'overview', label: 'Overview', href: '/account', icon: LayoutDashboard, views: ['overview'] },
    { key: 'orders', label: 'Orders', href: '/account/orders', icon: Package, views: ['orders', 'order'] },
    { key: 'addresses', label: 'Addresses', href: '/account/addresses', icon: MapPin, views: ['addresses'] },
    { key: 'profile', label: 'Profile', href: '/account/profile', icon: UserRound, views: ['profile'] },
];

const logout = () => router.post('/account/logout');

/** The built-in pages, then any an app added (reward coins, store credit). */
const menu = (account: AccountContext): Item[] => [...items, ...(account.links ?? []).map((l) => ({ key: l.href, label: l.label, href: l.href, icon: Gift, views: [] as AccountContext['view'][] }))];

function useAccount(): AccountContext | undefined {
    return useStorefront().context.account;
}

export function Sidebar({ props }: BlockProps<AccountAreaProps>) {
    const account = useAccount();

    if (!account) {
        return null;
    }

    return (
        <Container>
            <Heading level={1} className="mb-8 !text-3xl sm:!text-4xl">
                {props.heading || 'My account'}
            </Heading>
            <div className="grid items-start gap-8 md:grid-cols-[16rem_1fr] lg:gap-12">
                <aside className="rounded-sf-lg border border-current/10 bg-sf-surface p-3 text-sf-ink shadow-sm md:sticky md:top-24">
                    <div className="flex items-center gap-3 p-3">
                        <span className="flex size-11 shrink-0 items-center justify-center rounded-full bg-sf-ink font-bold text-sf-surface">{account.customer.firstName.slice(0, 1).toUpperCase()}</span>
                        <div className="min-w-0">
                            <p className="truncate font-semibold">{account.customer.name}</p>
                            <p className="truncate text-xs text-sf-muted">{account.customer.email}</p>
                        </div>
                    </div>
                    <nav aria-label="Account" className="mt-1 grid gap-0.5 border-t border-current/10 pt-2">
                        {menu(account).map((i) => {
                            const on = i.views.includes(account.view);

                            return (
                                <Link
                                    key={i.key}
                                    href={i.href}
                                    aria-current={on ? 'page' : undefined}
                                    className={cx('flex items-center gap-3 rounded-sf px-3 py-2.5 text-sm font-medium transition-colors', on ? 'bg-sf-ink text-sf-surface' : 'hover:bg-sf-subtle')}
                                >
                                    <i.icon className="size-4" /> {i.label}
                                </Link>
                            );
                        })}
                        <button type="button" onClick={logout} className="flex cursor-pointer items-center gap-3 rounded-sf px-3 py-2.5 text-left text-sm font-medium text-sf-muted transition-colors hover:bg-sf-subtle hover:text-sf-ink">
                            <LogOut className="size-4" /> Log out
                        </button>
                    </nav>
                </aside>
                <div className="min-w-0">
                    <AccountView account={account} />
                </div>
            </div>
        </Container>
    );
}

export function Tabs({ props }: BlockProps<AccountAreaProps>) {
    const account = useAccount();

    if (!account) {
        return null;
    }

    return (
        <Container className="max-w-4xl">
            <div className="mb-6 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <Heading level={1} className="!text-3xl sm:!text-4xl">
                        {props.heading || 'My account'}
                    </Heading>
                    <p className="mt-1 text-sm text-sf-muted">{account.customer.email}</p>
                </div>
                <button type="button" onClick={logout} className="inline-flex cursor-pointer items-center gap-2 text-sm font-semibold hover:underline">
                    <LogOut className="size-4" /> Log out
                </button>
            </div>
            <nav aria-label="Account" className="sf-scroller -mx-4 mb-8 flex gap-1 overflow-x-auto border-b border-current/10 px-4 sm:mx-0 sm:px-0">
                {menu(account).map((i) => {
                    const on = i.views.includes(account.view);

                    return (
                        <Link
                            key={i.key}
                            href={i.href}
                            aria-current={on ? 'page' : undefined}
                            className={cx('-mb-px shrink-0 border-b-2 px-4 py-3 text-sm font-semibold transition-colors', on ? 'border-sf-ink text-sf-ink' : 'border-transparent text-sf-muted hover:text-sf-ink')}
                        >
                            {i.label}
                        </Link>
                    );
                })}
            </nav>
            <AccountView account={account} />
        </Container>
    );
}

export function Cards({ props }: BlockProps<AccountAreaProps>) {
    const account = useAccount();

    if (!account) {
        return null;
    }

    return (
        <Container>
            <div className="mb-8 rounded-sf-lg bg-sf-subtle p-6 sm:p-8">
                <p className="text-sm text-sf-muted">{props.heading || 'My account'}</p>
                <Heading level={1} className="mt-1 !text-3xl sm:!text-4xl">
                    Hi, {account.customer.firstName}
                </Heading>
                <p className="mt-1 text-sm text-sf-muted">{account.customer.email}</p>
            </div>
            <nav aria-label="Account" className="mb-8 grid grid-cols-2 gap-3 md:grid-cols-5">
                {menu(account).map((i) => {
                    const on = i.views.includes(account.view);

                    return (
                        <Link
                            key={i.key}
                            href={i.href}
                            aria-current={on ? 'page' : undefined}
                            className={cx(
                                'flex flex-col items-center gap-2 rounded-sf-lg border p-4 text-center text-sm font-semibold shadow-sm transition-all',
                                on ? 'border-sf-ink bg-sf-ink text-sf-surface' : 'border-current/10 bg-sf-surface text-sf-ink hover:-translate-y-0.5 hover:shadow-md',
                            )}
                        >
                            <i.icon className="size-5" /> {i.label}
                        </Link>
                    );
                })}
                <button
                    type="button"
                    onClick={logout}
                    className="flex cursor-pointer flex-col items-center gap-2 rounded-sf-lg border border-current/10 bg-sf-surface p-4 text-center text-sm font-semibold text-sf-ink shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md"
                >
                    <LogOut className="size-5" /> Log out
                </button>
            </nav>
            <div className="mx-auto max-w-3xl">
                <AccountView account={account} />
            </div>
        </Container>
    );
}
