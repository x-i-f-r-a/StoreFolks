import { router, useForm } from '@inertiajs/react';
import { Check, Lock } from 'lucide-react';
import { useEffect, useState } from 'react';

import { ErrorBanner, SubmitButton, TextField } from '../../components/commerce';
import { Container, cx, Heading, Img, rupees, SfButton } from '../../components/ui';
import { useStorefront } from '../../renderer/StorefrontContext';
import type { BlockProps, CartData } from '../../types';
import type { CheckoutFormProps } from './index';
import { convertedPrices, inr, t } from '../../locale';
import { guard, rule } from '../../validation';
import type { Schema } from '../../validation';

type FormData = {
    name: string;
    phone: string;
    email: string;
    line1: string;
    line2: string;
    city: string;
    state: string;
    pincode: string;
    shipping_rate_id: number | null;
    payment_method: string;
    notes: string;
    save_address: boolean;
};

/** All checkout state and server round trips live here; the variants only choose the layout. */
function useCheckout() {
    const { context } = useStorefront();
    const cart = context.cart;
    const account = context.checkout;
    const saved = account?.customer?.addresses ?? [];
    const first = saved[0];
    // A returning shopper starts with their default address already filled in.
    const form = useForm<FormData>({
        name: first?.name ?? account?.customer?.name ?? '',
        phone: first?.phone ?? account?.customer?.phone ?? '',
        email: account?.customer?.email ?? '',
        line1: first?.line1 ?? '',
        line2: first?.line2 ?? '',
        city: first?.city ?? '',
        state: first?.state ?? '',
        pincode: first?.pincode ?? '',
        shipping_rate_id: cart?.shippingId ?? null,
        payment_method: context.payment ?? 'cod',
        notes: '',
        save_address: false,
    });
    const [addressId, setAddressId] = useState<number | 'new'>(first?.id ?? 'new');

    // Tell the store who is checking out once a valid contact is typed, so an abandoned checkout can be followed up.
    useEffect(() => {
        const { name, email, phone } = form.data;
        const goodEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        const goodPhone = /^[6-9]\d{9}$/.test(phone);

        if (!goodEmail && !goodPhone) {
            return;
        }

        const timer = setTimeout(() => {
            const xsrf = decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');
            fetch('/checkout/contact', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': xsrf },
                body: JSON.stringify({ name: name || null, email: goodEmail ? email : null, phone: goodPhone ? phone : null }),
                keepalive: true,
            }).catch(() => undefined);
        }, 1200);

        return () => clearTimeout(timer);
    }, [form.data.name, form.data.email, form.data.phone]); // eslint-disable-line react-hooks/exhaustive-deps

    /** Re-price on the server when shipping, payment or state change (GST depends on state). */
    const reprice = (patch: Partial<Pick<FormData, 'shipping_rate_id' | 'payment_method' | 'state'>>, base: FormData = form.data) => {
        const next = { ...base, ...patch };
        form.setData(next);
        router.get(
            '/checkout',
            { ...(next.shipping_rate_id ? { shipping: next.shipping_rate_id } : {}), payment: next.payment_method, ...(next.state ? { state: next.state } : {}) },
            { only: ['context'], preserveState: true, preserveScroll: true, replace: true },
        );
    };

    /** Fill the delivery fields from a saved address, or clear them for a new one. */
    const useAddress = (id: number | 'new') => {
        setAddressId(id);
        const a = saved.find((x) => x.id === id);
        const next = a
            ? { ...form.data, name: a.name, phone: a.phone ?? form.data.phone, line1: a.line1, line2: a.line2 ?? '', city: a.city, state: a.state, pincode: a.pincode, save_address: false }
            : { ...form.data, line1: '', line2: '', city: '', state: '', pincode: '' };
        reprice({ state: next.state }, next);
    };

    return { context, cart, form, reprice, account, saved, addressId, useAddress };
}

type Checkout = ReturnType<typeof useCheckout>;

function Summary({ cart }: { cart: CartData }) {
    return (
        <aside aria-label={t('Order summary')} className="rounded-sf-lg border border-current/10 bg-sf-surface p-5 text-sf-ink shadow-sm sm:p-6">
            <h2 className="mb-4 flex items-baseline justify-between text-lg font-bold">
                {t('Order summary')}
                <span className="text-sm font-normal text-sf-muted">
                    {cart.count} {cart.count === 1 ? 'item' : 'items'}
                </span>
            </h2>
            <ul className="space-y-3">
                {cart.lines.map((l) => (
                    <li key={l.variantId} className="flex items-center gap-3 text-sm">
                        <div className="relative w-14 shrink-0">
                            <Img image={l.image ? { url: l.image, alt: '' } : null} ratio="aspect-square" className="rounded-sf" />
                            <span className="absolute -top-2 -right-2 flex size-5 items-center justify-center rounded-full bg-sf-ink text-[11px] font-bold text-sf-surface">{l.qty}</span>
                        </div>
                        <div className="min-w-0 flex-1">
                            <p className="line-clamp-2 font-medium">{l.title}</p>
                            {l.variantTitle && <p className="text-xs text-sf-muted">{l.variantTitle}</p>}
                        </div>
                        <p className="font-medium">{rupees(l.total)}</p>
                    </li>
                ))}
            </ul>
            <dl className="mt-4 space-y-2 border-t border-current/10 pt-4 text-sm">
                <Row label={t('Subtotal')} value={rupees(cart.subtotal)} />
                {cart.discountTotal > 0 && <Row label={`Discount${cart.discountCode ? ` (${cart.discountCode})` : ''}`} value={`-${rupees(cart.discountTotal)}`} good />}
                <Row label={t('Shipping')} value={cart.shippingTotal === 0 ? 'Free' : rupees(cart.shippingTotal)} />
                {cart.codFee > 0 && <Row label={t('Cash on delivery fee')} value={rupees(cart.codFee)} />}
                {cart.taxTotal > 0 && <Row label={cart.taxIncluded ? 'Includes GST' : 'GST'} value={rupees(cart.taxTotal)} muted />}
            </dl>
            <p className="mt-3 flex justify-between border-t border-current/10 pt-3 text-lg font-bold">
                <span>{t('Total')}</span>
                <span>{rupees(cart.total)}</span>
            </p>
            {convertedPrices() && (
                <p className="mt-1 text-right text-xs text-sf-muted">
                    {t('Charged in rupees')}: {inr(cart.total)}
                </p>
            )}
        </aside>
    );
}

function Row({ label, value, good, muted }: { label: string; value: string; good?: boolean; muted?: boolean }) {
    return (
        <div className={cx('flex justify-between', good && 'text-emerald-700', muted && 'text-sf-muted')}>
            <dt>{label}</dt>
            <dd>{value}</dd>
        </div>
    );
}

function Section({ title, n, children }: { title: string; n: number; children: React.ReactNode }) {
    return (
        <fieldset className="grid gap-4 rounded-sf-lg border border-current/10 bg-sf-surface p-5 text-sf-ink shadow-sm sm:p-6">
            <legend className="float-left mb-1 flex items-center gap-3 text-lg font-bold">
                <span aria-hidden="true" className="flex size-7 items-center justify-center rounded-full bg-sf-ink text-sm text-sf-surface">
                    {n}
                </span>
                {title}
            </legend>
            <div className="clear-both grid gap-4">{children}</div>
        </fieldset>
    );
}

function Radio({ checked, onChange, title, detail, price, name }: { checked: boolean; onChange: () => void; title: string; detail?: string; price?: string; name: string }) {
    return (
        <label className={cx('flex min-h-14 cursor-pointer items-center gap-3 rounded-sf border px-4 py-3 transition-colors', checked ? 'border-sf-ink bg-sf-subtle ring-1 ring-sf-ink' : 'border-current/20 hover:border-current/40')}>
            <input type="radio" name={name} checked={checked} onChange={onChange} className="size-4 accent-[var(--sf-brand)]" />
            <span className="flex-1">
                <span className="block font-medium">{title}</span>
                {detail && <span className="block text-sm text-sf-muted">{detail}</span>}
            </span>
            {price && <span className="font-semibold">{price}</span>}
        </label>
    );
}

function Contact({ c }: { c: Checkout }) {
    const { form } = c;
    const e = form.errors;

    return (
        <Section title={t('Contact')} n={1}>
            <TextField label={t('Full name')} name="name" maxLength={100} autoComplete="name" value={form.data.name} onChange={(ev) => form.setData('name', ev.target.value)} error={e.name} />
            <TextField
                label={t('Mobile number')}
                name="phone"
                type="tel"
                inputMode="numeric"
                autoComplete="tel-national"
                maxLength={10}
                value={form.data.phone}
                onChange={(ev) => form.setData('phone', ev.target.value.replace(/\D/g, ''))}
                error={e.phone}
                hint={t('We will call or message you about your order.')}
            />
            {c.account?.customer ? (
                <p className="rounded-sf bg-sf-subtle px-3.5 py-3 text-sm">
                    {t('Order updates go to')}
                    <strong>{c.account.customer.email}</strong>
                </p>
            ) : (
                <TextField
                    label={t('Email')}
                    name="email"
                    type="email"
                    maxLength={255}
                    autoComplete="email"
                    value={form.data.email}
                    onChange={(ev) => form.setData('email', ev.target.value)}
                    error={e.email}
                    hint={t('We email your order details here.')}
                />
            )}
        </Section>
    );
}

function Address({ c }: { c: Checkout }) {
    const { form, reprice, context } = c;
    const e = form.errors;
    const mode = c.account?.mode;

    // Takeaway and dine-in: nothing to deliver, so say how the order reaches the shopper instead of asking for an address.
    if (mode && !mode.address) {
        return (
            <Section title={mode.label} n={2}>
                <p className="rounded-sf bg-sf-subtle px-4 py-3 text-sm">{mode.help}</p>
                {mode.incomplete && (
                    <p role="alert" className="text-sm font-medium text-red-600">
                        {mode.incomplete}{' '}
                        <a href="/" className="underline">
                            {t('Choose your table')}
                        </a>
                    </p>
                )}
            </Section>
        );
    }

    const picking = c.saved.length > 0;
    const showFields = !picking || c.addressId === 'new';

    return (
        <Section title={t('Delivery address')} n={2}>
            {picking && (
                <div className="grid gap-2">
                    {c.saved.map((a) => (
                        <Radio
                            key={a.id}
                            name="saved-address"
                            checked={c.addressId === a.id}
                            onChange={() => c.useAddress(a.id)}
                            title={`${a.name}${a.isDefault ? ' (default)' : ''}`}
                            detail={`${a.line1}${a.line2 ? `, ${a.line2}` : ''}, ${a.city}, ${a.state} ${a.pincode}`}
                        />
                    ))}
                    <Radio name="saved-address" checked={c.addressId === 'new'} onChange={() => c.useAddress('new')} title={t('Use a different address')} />
                </div>
            )}
            {showFields && (
                <>
                    <TextField label={t('Address')} name="line1" maxLength={255} autoComplete="address-line1" value={form.data.line1} onChange={(ev) => form.setData('line1', ev.target.value)} error={e.line1} />
                    <TextField label={t('Apartment, landmark (optional)')} name="line2" maxLength={255} autoComplete="address-line2" value={form.data.line2} onChange={(ev) => form.setData('line2', ev.target.value)} error={e.line2} />
                    <div className="grid gap-4 sm:grid-cols-2">
                        <TextField label={t('City')} name="city" maxLength={100} autoComplete="address-level2" value={form.data.city} onChange={(ev) => form.setData('city', ev.target.value)} error={e.city} />
                        <TextField
                            label={t('PIN code')}
                            name="pincode"
                            inputMode="numeric"
                            autoComplete="postal-code"
                            maxLength={6}
                            value={form.data.pincode}
                            onChange={(ev) => form.setData('pincode', ev.target.value.replace(/\D/g, ''))}
                            error={e.pincode}
                        />
                    </div>
                    <div className="grid gap-1.5">
                        <label htmlFor="state" className="text-sm font-medium">
                            {t('State')}
                        </label>
                        <select
                            id="state"
                            name="state"
                            autoComplete="address-level1"
                            value={form.data.state}
                            onChange={(ev) => reprice({ state: ev.target.value })}
                            aria-invalid={!!e.state}
                            className="h-12 w-full rounded-sf border border-current/25 bg-sf-surface px-3 text-base text-sf-ink aria-invalid:border-red-600"
                        >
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
                </>
            )}
            {c.account?.customer && showFields && (
                <label className="flex cursor-pointer items-center gap-2 text-sm">
                    <input type="checkbox" checked={form.data.save_address} onChange={(ev) => form.setData('save_address', ev.target.checked)} className="size-4 accent-[var(--sf-brand)]" />
                    {t('Save this address to my account')}
                </label>
            )}
            {e.state && !showFields && (
                <p role="alert" className="text-sm text-red-600">
                    {e.state}
                </p>
            )}
        </Section>
    );
}

/** Log in or sign up, or carry on as a guest; shown above the form depending on the store's settings. */
function AccountPanel({ c }: { c: Checkout }) {
    const account = c.account;

    if (!account || account.accounts === 'off') {
        return null;
    }

    if (account.customer) {
        return (
            <div className="mb-6 flex flex-wrap items-center gap-3 rounded-sf-lg border border-current/10 bg-sf-surface p-4 text-sm text-sf-ink shadow-sm">
                <span className="flex size-9 items-center justify-center rounded-full bg-sf-ink font-bold text-sf-surface">{account.customer.name.slice(0, 1).toUpperCase()}</span>
                <p className="min-w-0 flex-1">
                    {t('Checking out as')}
                    <strong>{account.customer.name}</strong>
                    <span className="block truncate text-xs text-sf-muted">{account.customer.email}</span>
                </p>
                <button type="button" onClick={() => router.post('/account/logout')} className="cursor-pointer font-semibold underline">
                    {t('Not you? Log out')}
                </button>
            </div>
        );
    }

    return (
        <div className="mb-6 rounded-sf-lg border border-current/10 bg-sf-surface p-4 text-sf-ink shadow-sm sm:p-5">
            <p className="font-semibold">{account.guestAllowed ? 'Have an account?' : 'Log in to check out'}</p>
            <p className="mt-0.5 text-sm text-sf-muted">
                {account.guestAllowed ? 'Log in to use your saved addresses and see this order later. Or just fill in the form below as a guest.' : 'This store needs you to log in or create an account before ordering.'}
            </p>
            <div className="mt-3 flex flex-wrap gap-2">
                <SfButton link={{ kind: 'url', href: '/account/login?next=/checkout' }} className="!min-h-10">
                    {t('Log in')}
                </SfButton>
                <SfButton link={{ kind: 'url', href: '/account/register?next=/checkout' }} variant="secondary" className="!min-h-10">
                    {t('Create account')}
                </SfButton>
            </div>
        </div>
    );
}

function Delivery({ c }: { c: Checkout }) {
    const { cart, form, reprice } = c;

    if (c.account?.mode && !c.account.mode.address) {
        return null;
    }

    if (!cart || cart.shippingOptions.length === 0) {
        return (
            <Section title={t('Delivery')} n={3}>
                <p className="rounded-sf bg-sf-subtle px-4 py-3 text-sm">{t('Free delivery on this order.')}</p>
            </Section>
        );
    }

    return (
        <Section title={t('Delivery')} n={3}>
            {cart.shippingOptions.map((o) => (
                <Radio key={o.id} name="shipping" checked={form.data.shipping_rate_id === o.id} onChange={() => reprice({ shipping_rate_id: o.id })} title={o.name} price={cart.freeShipping ? 'Free' : o.price === 0 ? 'Free' : rupees(o.price)} />
            ))}
        </Section>
    );
}

function Payment({ c, props }: { c: Checkout; props: CheckoutFormProps }) {
    const { context, form, reprice } = c;
    const methods = context.paymentMethods ?? [];

    return (
        <Section title={t('Payment')} n={c.account?.mode && !c.account.mode.address ? 3 : 4}>
            {methods.length === 0 && (context.paymentUnavailable ?? []).length === 0 ? (
                <ErrorBanner>{t('This store is not accepting orders right now. Please check back soon.')}</ErrorBanner>
            ) : (
                methods.map((m) => (
                    <Radio
                        key={m.id}
                        name="payment"
                        checked={form.data.payment_method === m.id}
                        onChange={() => reprice({ payment_method: m.id })}
                        title={m.label}
                        detail={m.note ?? (m.id === 'cod' ? t('Pay in cash or UPI when your order arrives.') : t('You will pay securely on the next page.'))}
                        price={m.fee > 0 ? `+${rupees(m.fee)}` : undefined}
                    />
                ))
            )}
            {/* A method the store offers but this order cannot use: say why, instead of letting it quietly vanish. */}
            {(context.paymentUnavailable ?? []).map((m) => (
                <p key={m.id} className="rounded-sf border border-current/15 bg-sf-subtle px-3.5 py-3 text-sm text-sf-muted">
                    {m.reason}
                </p>
            ))}
            {form.errors.payment_method && (
                <p role="alert" className="text-sm text-red-600">
                    {form.errors.payment_method}
                </p>
            )}
            {props.askNotes !== false && (
                <div className="grid gap-1.5">
                    <label htmlFor="notes" className="text-sm font-medium">
                        {t('Order notes (optional)')}
                    </label>
                    <textarea id="notes" rows={2} maxLength={500} value={form.data.notes} onChange={(ev) => form.setData('notes', ev.target.value)} className="rounded-sf border border-current/25 bg-sf-surface px-3 py-2 text-base text-sf-ink" />
                </div>
            )}
        </Section>
    );
}

function Place({ c }: { c: Checkout }) {
    const { cart, form, context } = c;

    return (
        <div className="grid gap-3">
            <ErrorBanner>{(form.errors as Record<string, string>).cart}</ErrorBanner>
            <SubmitButton disabled={form.processing || !cart || (context.paymentMethods ?? []).length === 0} className="!min-h-14 gap-2 shadow-md">
                <Lock className="size-4" aria-hidden="true" />
                {form.processing ? t('Placing order...') : `${t('Place order')} · ${cart ? rupees(cart.total) : ''}`}
            </SubmitButton>
            <p className="text-center text-xs text-sf-muted">Secure checkout. By placing your order you agree to the store&apos;s terms.</p>
        </div>
    );
}

function EmptyCart() {
    return (
        <Container className="py-10 text-center">
            <Heading level={1}>{t('Nothing to check out')}</Heading>
            <p className="mt-2 text-sf-muted">{t('Your cart is empty.')}</p>
            <div className="mt-6">
                <SfButton link={{ kind: 'home', href: '/' }}>{t('Continue shopping')}</SfButton>
            </div>
        </Container>
    );
}

/** Where the shopper is in the purchase: cart, then this page, then the confirmation. */
function Trail() {
    const steps = [
        { label: 'Cart', href: '/cart' },
        { label: 'Details and payment', href: null },
        { label: 'Confirmation', href: null },
    ];

    return (
        <nav aria-label={t('Purchase progress')} className="mb-4">
            <ol className="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs font-medium sm:text-sm">
                {steps.map((step, i) => (
                    <li key={step.label} className="flex items-center gap-2" aria-current={i === 1 ? 'step' : undefined}>
                        {step.href ? (
                            <a href={step.href} className="text-sf-muted underline-offset-4 hover:text-sf-ink hover:underline">
                                {step.label}
                            </a>
                        ) : (
                            <span className={i === 1 ? 'font-semibold text-sf-ink' : 'text-sf-muted'}>{step.label}</span>
                        )}
                        {i < steps.length - 1 && (
                            <span aria-hidden="true" className="text-sf-muted">
                                &rsaquo;
                            </span>
                        )}
                    </li>
                ))}
            </ol>
        </nav>
    );
}

/** What must be filled in before an order can be placed. A takeaway or dine-in order has no delivery address. */
function checkoutSchema(c: ReturnType<typeof useCheckout>): Schema {
    const delivery = !c.account?.mode || c.account.mode.address;

    return {
        name: [rule.required(), rule.min(2), rule.max(100)],
        phone: [rule.required(), rule.phone()],
        email: c.account?.customer ? [rule.email(), rule.max(255)] : [rule.required(), rule.email(), rule.max(255)],
        ...(delivery ? { line1: [rule.required(), rule.max(255)], line2: [rule.max(255)], city: [rule.required(), rule.max(100)], state: [rule.required()], pincode: [rule.required(), rule.pin()] } : {}),
        notes: [rule.max(500)],
    };
}

function Wrapper({ props, layout }: { props: CheckoutFormProps; layout: 'single' | 'split' | 'steps' }) {
    const c = useCheckout();
    const [step, setStep] = useState(0);
    const { cart, form } = c;

    if (!cart || cart.lines.length === 0) {
        return <EmptyCart />;
    }

    const submit = (e: React.FormEvent) => {
        e.preventDefault();

        if (!guard(form, checkoutSchema(c))) {
            if (layout === 'steps') {
                setStep(0);
            }

            return;
        }

        form.post('/checkout', {
            preserveScroll: true,
            onError: (errors) => {
                if (layout === 'steps') {
                    const keys = Object.keys(errors);
                    setStep(keys.some((k) => ['name', 'phone', 'email', 'line1', 'line2', 'city', 'state', 'pincode'].includes(k)) ? 0 : keys.includes('payment_method') ? 2 : 1);
                }
            },
        });
    };

    const head = (
        <>
            {layout !== 'steps' && <Trail />}
            <Heading level={1} className="mb-6 !text-3xl sm:!text-4xl">
                {props.heading || t('Checkout')}
            </Heading>
            {props.notice && <p className="mb-6 text-sf-muted">{props.notice}</p>}
            <AccountPanel c={c} />
        </>
    );

    if (layout === 'steps') {
        const steps = [t('Details'), t('Delivery'), t('Payment')];

        return (
            <Container className="max-w-2xl">
                {head}
                <ol className="mb-6 flex items-center gap-2 text-sm" aria-label={t('Checkout steps')}>
                    {steps.map((label, i) => (
                        <li key={label} aria-current={i === step ? 'step' : undefined} className={cx('flex flex-1 items-center gap-2 border-b-2 pb-2', i <= step ? 'border-sf-brand font-semibold' : 'border-current/15 text-sf-muted')}>
                            <span className={cx('flex size-6 items-center justify-center rounded-full text-xs', i < step ? 'bg-sf-brand text-sf-brand-contrast' : 'border border-current/30')}>{i < step ? <Check className="size-3.5" /> : i + 1}</span>
                            <span className="hidden sm:inline">{label}</span>
                        </li>
                    ))}
                </ol>
                <form onSubmit={submit} noValidate className="grid gap-8">
                    {step === 0 && (
                        <>
                            <Contact c={c} />
                            <Address c={c} />
                        </>
                    )}
                    {step === 1 && <Delivery c={c} />}
                    {step === 2 && (
                        <>
                            <Payment c={c} props={props} />
                            <Summary cart={cart} />
                            <Place c={c} />
                        </>
                    )}
                    <div className="flex gap-3">
                        {step > 0 && (
                            <button type="button" onClick={() => setStep(step - 1)} className="min-h-12 flex-1 rounded-sf border-2 border-current/25 font-semibold">
                                {t('Back')}
                            </button>
                        )}
                        {step < 2 && (
                            <button
                                type="button"
                                onClick={() => {
                                    if (step === 0 && !guard(form, checkoutSchema(c))) {
                                        return;
                                    }

                                    setStep(step + 1);
                                }}
                                className="min-h-12 flex-1 rounded-sf bg-sf-brand font-semibold text-sf-brand-contrast"
                            >
                                {t('Continue')}
                            </button>
                        )}
                    </div>
                </form>
            </Container>
        );
    }

    const fields = (
        <form onSubmit={submit} noValidate className="grid gap-8">
            <Contact c={c} />
            <Address c={c} />
            <Delivery c={c} />
            <Payment c={c} props={props} />
            <Place c={c} />
        </form>
    );

    if (layout === 'single') {
        return (
            <Container className="max-w-2xl">
                {head}
                <div className="mb-8">
                    <Summary cart={cart} />
                </div>
                {fields}
            </Container>
        );
    }

    return (
        <Container>
            {head}
            <div className="grid items-start gap-8 lg:grid-cols-[1fr_24rem] lg:gap-12">
                {fields}
                <div className="order-first lg:sticky lg:top-24 lg:order-last">
                    <Summary cart={cart} />
                </div>
            </div>
        </Container>
    );
}

export const Single = ({ props }: BlockProps<CheckoutFormProps>) => <Wrapper props={props} layout="single" />;
export const Split = ({ props }: BlockProps<CheckoutFormProps>) => <Wrapper props={props} layout="split" />;
export const Steps = ({ props }: BlockProps<CheckoutFormProps>) => <Wrapper props={props} layout="steps" />;
