import { Link, router, useForm, usePage } from '@inertiajs/react';
import { CheckCircle2, Loader2, MailWarning, MapPin, Package, Pencil, Plus, Star, Trash2 } from 'lucide-react';
import { useState } from 'react';

import { ErrorBanner, SubmitButton, TextField } from '../../components/commerce';
import { cx, Img, rupees, SfButton } from '../../components/ui';
import { useStorefront } from '../../renderer/StorefrontContext';
import type { AccountContext, OrderSummary, SavedAddress } from '../../types';
import { t } from '../../locale';
import { guard, rule } from '../../validation';

const date = (iso: string | null) => (iso ? new Date(iso).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) : '');

const chip = {
    green: 'bg-emerald-100 text-emerald-800',
    amber: 'bg-amber-100 text-amber-800',
    red: 'bg-red-100 text-red-800',
    gray: 'bg-sf-subtle text-sf-muted',
} as const;

/** One or two small labels that say where an order is. */
export function StatusChips({ order }: { order: Pick<OrderSummary, 'status' | 'paymentStatus' | 'fulfillmentStatus'> }) {
    if (order.status === 'cancelled') {
        return <span className={cx('sf-chip', chip.red)}>{t('Cancelled')}</span>;
    }

    const fulfil = { unfulfilled: ['Getting ready', 'amber'], partial: ['Partly shipped', 'amber'], fulfilled: ['Shipped', 'green'] }[order.fulfillmentStatus] ?? [order.fulfillmentStatus, 'gray'];
    const pay = { pending: ['Payment pending', 'gray'], paid: ['Paid', 'green'], partially_refunded: ['Partly refunded', 'gray'], refunded: ['Refunded', 'gray'] }[order.paymentStatus] ?? [order.paymentStatus, 'gray'];

    return (
        <span className="flex flex-wrap gap-1.5">
            <span className={cx('sf-chip', chip[fulfil[1] as keyof typeof chip])}>{fulfil[0]}</span>
            <span className={cx('sf-chip', chip[pay[1] as keyof typeof chip])}>{pay[0]}</span>
        </span>
    );
}

export function Flash() {
    const flash = (usePage().props as { flash?: { success?: string | null } }).flash;

    return flash?.success ? (
        <p role="status" className="mb-5 flex items-center gap-2 rounded-sf bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
            <CheckCircle2 className="size-4 shrink-0" /> {flash.success}
        </p>
    ) : null;
}

function VerifyBanner({ account }: { account: AccountContext }) {
    if (account.customer.verified) {
        return null;
    }

    return (
        <div className="mb-5 flex flex-wrap items-center gap-3 rounded-sf-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
            <MailWarning className="size-5 shrink-0" />
            <p className="min-w-0 flex-1">
                <strong>{t('Confirm your email.')}</strong> We sent a link to {account.customer.email}.
                {account.hiddenOrders > 0 && ` Your ${account.hiddenOrders} earlier ${account.hiddenOrders === 1 ? 'order appears' : 'orders appear'} here once it is confirmed.`}
            </p>
            <button type="button" onClick={() => router.post('/account/verify/resend', {}, { preserveScroll: true })} className="cursor-pointer font-semibold underline">
                {t('Send again')}
            </button>
        </div>
    );
}

const panel = 'rounded-sf-lg border border-current/10 bg-sf-surface p-5 text-sf-ink shadow-sm sm:p-6';
const h2 = 'mb-4 text-lg font-bold';

function OrderRow({ order }: { order: OrderSummary }) {
    return (
        <li>
            <Link href={`/account/orders/${order.number}`} className="flex items-center gap-4 rounded-sf-lg border border-current/10 bg-sf-surface p-3 text-sf-ink shadow-sm transition-shadow hover:shadow-md sm:p-4">
                <div className="flex shrink-0 -space-x-3">
                    {(order.images.length ? order.images.slice(0, 3) : [null]).map((src, i) => (
                        <div key={i} className="w-12 overflow-hidden rounded-sf ring-2 ring-sf-surface sm:w-14">
                            <Img image={src ? { url: src, alt: '' } : null} ratio="aspect-square" />
                        </div>
                    ))}
                </div>
                <div className="min-w-0 flex-1">
                    <p className="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span className="font-semibold">Order #{order.number}</span>
                        <StatusChips order={order} />
                    </p>
                    <p className="mt-1 truncate text-sm text-sf-muted">
                        {date(order.placedAt)} · {order.itemCount} {order.itemCount === 1 ? 'item' : 'items'}
                        {order.titles[0] ? ` · ${order.titles[0]}${order.itemCount > 1 ? ' and more' : ''}` : ''}
                    </p>
                </div>
                <p className="shrink-0 font-semibold tabular-nums">{rupees(order.total)}</p>
            </Link>
        </li>
    );
}

export function Overview({ account }: { account: AccountContext }) {
    const address = account.addresses?.find((a) => a.isDefault) ?? account.addresses?.[0];

    return (
        <div className="grid gap-6">
            <div>
                <p className="text-sm text-sf-muted">{t('Welcome back')}</p>
                <h2 className="text-2xl font-bold">{account.customer.firstName}</h2>
            </div>
            <div className="grid grid-cols-2 gap-3">
                <div className={panel}>
                    <p className="text-sm text-sf-muted">{t('Orders')}</p>
                    <p className="mt-1 text-3xl font-bold tabular-nums">{account.stats?.orders ?? 0}</p>
                </div>
                <div className={panel}>
                    <p className="text-sm text-sf-muted">{t('Total spent')}</p>
                    <p className="mt-1 text-3xl font-bold tabular-nums">{rupees(account.stats?.spent ?? 0)}</p>
                </div>
            </div>

            <section>
                <div className="mb-3 flex items-baseline justify-between">
                    <h2 className="text-lg font-bold">{t('Recent orders')}</h2>
                    {(account.orders?.length ?? 0) > 0 && (
                        <Link href="/account/orders" className="text-sm font-semibold hover:underline">
                            {t('View all')}
                        </Link>
                    )}
                </div>
                {account.orders?.length ? (
                    <ul className="grid gap-3">
                        {account.orders.map((o) => (
                            <OrderRow key={o.number} order={o} />
                        ))}
                    </ul>
                ) : (
                    <div className={cx(panel, 'text-center')}>
                        <Package className="mx-auto size-8 text-sf-muted" />
                        <p className="mt-3 font-semibold">{t('No orders yet')}</p>
                        <p className="mt-1 mb-4 text-sm text-sf-muted">{t('When you place an order it shows up here.')}</p>
                        <SfButton link={{ kind: 'home', href: '/' }}>{t('Start shopping')}</SfButton>
                    </div>
                )}
            </section>

            <section className={panel}>
                <div className="mb-3 flex items-baseline justify-between">
                    <h2 className="text-lg font-bold">{t('Default address')}</h2>
                    <Link href="/account/addresses" className="text-sm font-semibold hover:underline">
                        {address ? 'Manage' : 'Add'}
                    </Link>
                </div>
                {address ? <AddressLines a={address} /> : <p className="text-sm text-sf-muted">{t('No saved address yet. Save one to check out faster.')}</p>}
            </section>
        </div>
    );
}

export function Orders({ account }: { account: AccountContext }) {
    const p = account.pagination;

    return (
        <div>
            <h2 className={h2}>{t('Your orders')}</h2>
            {account.orders?.length ? (
                <>
                    <ul className="grid gap-3">
                        {account.orders.map((o) => (
                            <OrderRow key={o.number} order={o} />
                        ))}
                    </ul>
                    {p && p.lastPage > 1 && (
                        <nav aria-label={t('Pages')} className="mt-6 flex items-center justify-center gap-3 text-sm">
                            {p.page > 1 && (
                                <Link href={`/account/orders?page=${p.page - 1}`} className="sf-btn sf-btn-secondary !min-h-10">
                                    {t('Previous')}
                                </Link>
                            )}
                            <span className="text-sf-muted">
                                Page {p.page} of {p.lastPage}
                            </span>
                            {p.page < p.lastPage && (
                                <Link href={`/account/orders?page=${p.page + 1}`} className="sf-btn sf-btn-secondary !min-h-10">
                                    {t('Next')}
                                </Link>
                            )}
                        </nav>
                    )}
                </>
            ) : (
                <div className={cx(panel, 'text-center')}>
                    <Package className="mx-auto size-8 text-sf-muted" />
                    <p className="mt-3 font-semibold">{t('No orders yet')}</p>
                    <div className="mt-4">
                        <SfButton link={{ kind: 'home', href: '/' }}>{t('Start shopping')}</SfButton>
                    </div>
                </div>
            )}
        </div>
    );
}

export function OrderDetail({ account }: { account: AccountContext }) {
    const order = account.order;

    if (!order) {
        return null;
    }

    return (
        <div className="grid gap-5">
            <div>
                <Link href="/account/orders" className="text-sm font-semibold text-sf-muted hover:text-sf-ink">
                    ← All orders
                </Link>
                <div className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-2">
                    <h2 className="text-2xl font-bold">Order #{order.number}</h2>
                    <StatusChips order={order} />
                </div>
                <p className="mt-1 text-sm text-sf-muted">Placed on {date(order.placedAt)}</p>
            </div>

            {order.links && order.links.length > 0 && (
                <div className={panel}>
                    <h3 className="mb-2 font-bold">{t('Need help with this order?')}</h3>
                    {order.links.map((l) => (
                        <a key={l.href} href={l.href} className="text-sm font-semibold underline">
                            {l.label}
                        </a>
                    ))}
                </div>
            )}

            {order.tracking.length > 0 && (
                <div className={panel}>
                    <h3 className="mb-2 font-bold">{t('Tracking')}</h3>
                    <ul className="grid gap-1 text-sm">
                        {order.tracking.map((tr, i) => (
                            <li key={i}>
                                {tr.company ?? 'Shipment'} {tr.number && <span className="font-medium">{tr.number}</span>}{' '}
                                {tr.url && (
                                    <a href={tr.url} target="_blank" rel="noopener noreferrer" className="font-semibold underline">
                                        {t('Track')}
                                    </a>
                                )}
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            <div className={panel}>
                <h3 className="mb-3 font-bold">{t('Items')}</h3>
                <ul className="divide-y divide-current/10">
                    {order.items.map((i, idx) => (
                        <li key={idx} className="flex items-center gap-3 py-3 text-sm">
                            <div className="relative w-14 shrink-0">
                                <Img image={i.image ? { url: i.image, alt: '' } : null} ratio="aspect-square" className="rounded-sf" />
                                <span className="absolute -top-2 -right-2 flex size-5 items-center justify-center rounded-full bg-sf-ink text-[11px] font-bold text-sf-surface">{i.quantity}</span>
                            </div>
                            <div className="min-w-0 flex-1">
                                <p className="font-medium">{i.title}</p>
                                {i.variantTitle && <p className="text-xs text-sf-muted">{i.variantTitle}</p>}
                            </div>
                            <p className="font-medium tabular-nums">{rupees(i.total)}</p>
                        </li>
                    ))}
                </ul>
                <dl className="mt-3 space-y-1.5 border-t border-current/10 pt-3 text-sm">
                    <div className="flex justify-between">
                        <dt>{t('Subtotal')}</dt>
                        <dd className="tabular-nums">{rupees(order.subtotal)}</dd>
                    </div>
                    {order.discount > 0 && (
                        <div className="flex justify-between text-emerald-700">
                            <dt>{t('Discount')}</dt>
                            <dd className="tabular-nums">-{rupees(order.discount)}</dd>
                        </div>
                    )}
                    <div className="flex justify-between">
                        <dt>{t('Shipping')}</dt>
                        <dd className="tabular-nums">{order.shipping ? rupees(order.shipping) : 'Free'}</dd>
                    </div>
                    {order.codFee > 0 && (
                        <div className="flex justify-between">
                            <dt>{t('Cash on delivery fee')}</dt>
                            <dd className="tabular-nums">{rupees(order.codFee)}</dd>
                        </div>
                    )}
                    <div className="flex justify-between border-t border-current/10 pt-2 text-base font-bold">
                        <dt>{t('Total')}</dt>
                        <dd className="tabular-nums">{rupees(order.total)}</dd>
                    </div>
                </dl>
            </div>

            {order.address && (
                <div className={panel}>
                    <h3 className="mb-2 font-bold">{t('Delivery address')}</h3>
                    <p className="text-sm leading-relaxed">
                        <strong>{order.address.name}</strong>
                        {order.address.lines.map((l) => (
                            <span key={l} className="block text-sf-muted">
                                {l}
                            </span>
                        ))}
                        {order.address.phone && <span className="block text-sf-muted">{order.address.phone}</span>}
                    </p>
                </div>
            )}

            <div>
                <Link href={`/orders/${order.token}`} className="text-sm font-semibold underline">
                    {t('Open the shareable order page')}
                </Link>
            </div>
        </div>
    );
}

export function Profile({ account }: { account: AccountContext }) {
    const c = account.customer;
    const profile = useForm({ name: c.name, phone: c.phone ?? '', accepts_marketing: c.acceptsMarketing });
    const password = useForm({ current_password: '', password: '', password_confirmation: '' });

    return (
        <div className="grid gap-6">
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    if (!guard(profile, { name: [rule.required(), rule.min(2), rule.max(100)], phone: [rule.phone()] })) return;
                    profile.put('/account/profile', { preserveScroll: true });
                }}
                className={cx(panel, 'grid gap-4')}
                noValidate
            >
                <h2 className="text-lg font-bold">{t('Your details')}</h2>
                <TextField label={t('Full name')} name="name" autoComplete="name" value={profile.data.name} onChange={(e) => profile.setData('name', e.target.value)} error={profile.errors.name} />
                <TextField label={t('Email')} name="email" value={c.email ?? ''} readOnly disabled hint={t('Your email is how you log in. Contact the store to change it.')} />
                <TextField label={t('Mobile number')} name="phone" type="tel" inputMode="numeric" maxLength={10} value={profile.data.phone} onChange={(e) => profile.setData('phone', e.target.value.replace(/\D/g, ''))} error={profile.errors.phone} />
                <label className="flex cursor-pointer items-center gap-2 text-sm">
                    <input type="checkbox" checked={profile.data.accepts_marketing} onChange={(e) => profile.setData('accepts_marketing', e.target.checked)} className="size-4 accent-[var(--sf-brand)]" />
                    {t('Send me news and offers by email')}
                </label>
                <div>
                    <button type="submit" disabled={profile.processing} className="sf-btn sf-btn-primary sf-btn-solid">
                        {profile.processing && <Loader2 className="size-4 animate-spin" />} Save changes
                    </button>
                </div>
            </form>

            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    if (!guard(password, { current_password: [rule.required(), rule.max(255)], password: [rule.required(), rule.min(8), rule.max(100)], password_confirmation: [rule.required(), rule.same('password')] })) return;
                    password.put('/account/password', { preserveScroll: true, onSuccess: () => password.reset() });
                }}
                className={cx(panel, 'grid gap-4')}
                noValidate
            >
                <h2 className="text-lg font-bold">{t('Change password')}</h2>
                <TextField
                    label={t('Current password')}
                    name="current_password"
                    type="password"
                    autoComplete="current-password"
                    value={password.data.current_password}
                    onChange={(e) => password.setData('current_password', e.target.value)}
                    error={password.errors.current_password}
                />
                <TextField
                    label={t('New password')}
                    name="password"
                    type="password"
                    autoComplete="new-password"
                    value={password.data.password}
                    onChange={(e) => password.setData('password', e.target.value)}
                    error={password.errors.password}
                    hint={t('At least 8 characters.')}
                />
                <TextField
                    label={t('Confirm new password')}
                    name="password_confirmation"
                    type="password"
                    autoComplete="new-password"
                    value={password.data.password_confirmation}
                    onChange={(e) => password.setData('password_confirmation', e.target.value)}
                />
                <div>
                    <button type="submit" disabled={password.processing || !password.data.password} className="sf-btn sf-btn-primary sf-btn-solid">
                        {password.processing && <Loader2 className="size-4 animate-spin" />} Update password
                    </button>
                </div>
            </form>
        </div>
    );
}

function AddressLines({ a }: { a: SavedAddress }) {
    return (
        <p className="text-sm leading-relaxed">
            <strong>{a.name}</strong>
            <span className="block text-sf-muted">{a.line1}</span>
            {a.line2 && <span className="block text-sf-muted">{a.line2}</span>}
            <span className="block text-sf-muted">
                {a.city}, {a.state} {a.pincode}
            </span>
            {a.phone && <span className="block text-sf-muted">{a.phone}</span>}
        </p>
    );
}

function AddressForm({ initial, onDone }: { initial?: SavedAddress; onDone: () => void }) {
    const { context } = useStorefront();
    const form = useForm({
        name: initial?.name ?? '',
        phone: initial?.phone ?? '',
        line1: initial?.line1 ?? '',
        line2: initial?.line2 ?? '',
        city: initial?.city ?? '',
        state: initial?.state ?? '',
        pincode: initial?.pincode ?? '',
        is_default: initial?.isDefault ?? false,
    });
    const e = form.errors;
    const set = (k: keyof typeof form.data) => (ev: React.ChangeEvent<HTMLInputElement>) => form.setData(k, ev.target.value as never);

    return (
        <form
            noValidate
            onSubmit={(ev) => {
                ev.preventDefault();
                if (
                    !guard(form, {
                        name: [rule.required(), rule.min(2), rule.max(100)],
                        phone: [rule.required(), rule.phone()],
                        line1: [rule.required(), rule.max(255)],
                        line2: [rule.max(255)],
                        city: [rule.required(), rule.max(100)],
                        state: [rule.required()],
                        pincode: [rule.required(), rule.pin()],
                    })
                )
                    return;
                const options = { preserveScroll: true, onSuccess: onDone };

                if (initial) {
                    form.put(`/account/addresses/${initial.id}`, options);
                } else {
                    form.post('/account/addresses', options);
                }
            }}
            className={cx(panel, 'grid gap-4')}
        >
            <h3 className="font-bold">{initial ? 'Edit address' : 'New address'}</h3>
            <div className="grid gap-4 sm:grid-cols-2">
                <TextField label={t('Full name')} name="name" value={form.data.name} onChange={set('name')} error={e.name} />
                <TextField label={t('Mobile number')} name="phone" type="tel" inputMode="numeric" maxLength={10} value={form.data.phone} onChange={(ev) => form.setData('phone', ev.target.value.replace(/\D/g, ''))} error={e.phone} />
            </div>
            <TextField label={t('Address')} name="line1" value={form.data.line1} onChange={set('line1')} error={e.line1} />
            <TextField label={t('Apartment, landmark (optional)')} name="line2" value={form.data.line2} onChange={set('line2')} error={e.line2} />
            <div className="grid gap-4 sm:grid-cols-3">
                <TextField label={t('City')} name="city" value={form.data.city} onChange={set('city')} error={e.city} />
                <div className="grid gap-1.5">
                    <label htmlFor="addr-state" className="text-[13px] font-semibold">
                        {t('State')}
                    </label>
                    <select id="addr-state" value={form.data.state} onChange={(ev) => form.setData('state', ev.target.value)} className="h-12 rounded-sf border border-current/20 bg-sf-surface px-3 text-base text-sf-ink">
                        <option value="">{t('Choose your state')}</option>
                        {(context.states ?? []).map((s) => (
                            <option key={s}>{s}</option>
                        ))}
                    </select>
                    {e.state && (
                        <p role="alert" className="text-sm text-red-600">
                            {e.state}
                        </p>
                    )}
                </div>
                <TextField label={t('PIN code')} name="pincode" inputMode="numeric" maxLength={6} value={form.data.pincode} onChange={(ev) => form.setData('pincode', ev.target.value.replace(/\D/g, ''))} error={e.pincode} />
            </div>
            <label className="flex cursor-pointer items-center gap-2 text-sm">
                <input type="checkbox" checked={form.data.is_default} onChange={(ev) => form.setData('is_default', ev.target.checked)} className="size-4 accent-[var(--sf-brand)]" />
                {t('Make this my default address')}
            </label>
            <div className="flex gap-3">
                <SubmitButton disabled={form.processing} className="!w-auto">
                    {t('Save address')}
                </SubmitButton>
                <button type="button" onClick={onDone} className="sf-btn sf-btn-secondary">
                    {t('Cancel')}
                </button>
            </div>
        </form>
    );
}

export function Addresses({ account }: { account: AccountContext }) {
    const [editing, setEditing] = useState<SavedAddress | 'new' | null>(null);
    const list = account.addresses ?? [];

    return (
        <div className="grid gap-5">
            <div className="flex items-center justify-between">
                <h2 className="text-lg font-bold">{t('Saved addresses')}</h2>
                {editing === null && list.length < 10 && (
                    <button type="button" onClick={() => setEditing('new')} className="sf-btn sf-btn-secondary !min-h-10">
                        <Plus className="size-4" />
                        {t('Add address')}
                    </button>
                )}
            </div>

            {editing && <AddressForm initial={editing === 'new' ? undefined : editing} onDone={() => setEditing(null)} />}

            {list.length === 0 && editing === null && (
                <div className={cx(panel, 'text-center')}>
                    <MapPin className="mx-auto size-8 text-sf-muted" />
                    <p className="mt-3 font-semibold">{t('No saved addresses')}</p>
                    <p className="mt-1 text-sm text-sf-muted">{t('Add one now and use it at checkout.')}</p>
                </div>
            )}

            <ul className="grid gap-3 sm:grid-cols-2">
                {list.map((a) => (
                    <li key={a.id} className={cx(panel, 'flex flex-col gap-3')}>
                        {a.isDefault && (
                            <span className="sf-chip w-fit bg-sf-ink text-sf-surface">
                                <Star className="size-3" />
                                {t('Default')}
                            </span>
                        )}
                        <AddressLines a={a} />
                        <div className="mt-auto flex gap-2 pt-1 text-sm">
                            <button type="button" onClick={() => setEditing(a)} className="inline-flex cursor-pointer items-center gap-1.5 font-semibold hover:underline">
                                <Pencil className="size-3.5" />
                                {t('Edit')}
                            </button>
                            <button
                                type="button"
                                onClick={() => window.confirm('Remove this address?') && router.delete(`/account/addresses/${a.id}`, { preserveScroll: true })}
                                className="inline-flex cursor-pointer items-center gap-1.5 font-semibold text-red-700 hover:underline"
                            >
                                <Trash2 className="size-3.5" />
                                {t('Remove')}
                            </button>
                        </div>
                    </li>
                ))}
            </ul>
        </div>
    );
}

/** The part of the account that changes with the address: one view at a time. */
export function AccountView({ account }: { account: AccountContext }) {
    return (
        <>
            <Flash />
            <VerifyBanner account={account} />
            <ErrorBanner>{(usePage().props.errors as Record<string, string> | undefined)?.address}</ErrorBanner>
            {account.view === 'overview' && <Overview account={account} />}
            {account.view === 'orders' && <Orders account={account} />}
            {account.view === 'order' && <OrderDetail account={account} />}
            {account.view === 'profile' && <Profile account={account} />}
            {account.view === 'addresses' && <Addresses account={account} />}
        </>
    );
}
