import { Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, Eye, EyeOff, Loader2, MailCheck, PackageCheck, ShieldCheck, TriangleAlert, UserRound } from 'lucide-react';
import { useState } from 'react';

import { TextField } from '../../components/commerce';
import { Container, cx, Eyebrow, Heading, Img, SfButton } from '../../components/ui';
import { useStorefront } from '../../renderer/StorefrontContext';
import type { BlockProps } from '../../types';
import type { CustomerAuthProps } from './index';
import { t } from '../../locale';
import { guard, rule } from '../../validation';

function PasswordField({ label, name, value, onChange, error, autoComplete, hint }: { label: string; name: string; value: string; onChange: (v: string) => void; error?: string; autoComplete: string; hint?: string }) {
    const [shown, setShown] = useState(false);

    return (
        <div className="relative">
            <TextField label={label} name={name} type={shown ? 'text' : 'password'} autoComplete={autoComplete} value={value} onChange={(e) => onChange(e.target.value)} error={error} hint={hint} className="[&_input]:pr-11" />
            <button
                type="button"
                onClick={() => setShown(!shown)}
                aria-label={shown ? 'Hide password' : 'Show password'}
                className="absolute top-[2.125rem] right-1 inline-flex size-10 cursor-pointer items-center justify-center rounded-sf text-sf-muted hover:text-sf-ink"
            >
                {shown ? <EyeOff className="size-4" /> : <Eye className="size-4" />}
            </button>
        </div>
    );
}

function LoginForm({ next }: { next: string | null }) {
    const form = useForm({ email: '', password: '', remember: false, next: next ?? '' });

    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                if (!guard(form, { email: [rule.required(), rule.email(), rule.max(255)], password: [rule.required(), rule.max(255)] })) return;
                form.post('/account/login', { preserveScroll: true, onFinish: () => form.setData('password', '') });
            }}
            className="grid gap-4"
            noValidate
        >
            <TextField label={t('Email')} name="email" type="email" maxLength={255} autoComplete="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} error={form.errors.email} />
            <PasswordField label={t('Password')} name="password" autoComplete="current-password" value={form.data.password} onChange={(v) => form.setData('password', v)} error={form.errors.password} />
            <div className="flex flex-wrap items-center justify-between gap-2">
                <label className="flex cursor-pointer items-center gap-2 text-sm">
                    <input type="checkbox" checked={form.data.remember} onChange={(e) => form.setData('remember', e.target.checked)} className="size-4 accent-[var(--sf-brand)]" />
                    {t('Keep me logged in')}
                </label>
                <Link href="/account/forgot-password" className="text-sm font-semibold underline underline-offset-4 hover:opacity-80">
                    {t('Forgot password?')}
                </Link>
            </div>
            <button type="submit" disabled={form.processing} className="sf-btn sf-btn-primary sf-btn-solid !min-h-12 w-full">
                {form.processing && <Loader2 className="size-4 animate-spin" />} Log in
            </button>
        </form>
    );
}

function ForgotForm({ sent }: { sent: boolean }) {
    const form = useForm({ email: '' });

    if (sent) {
        return (
            <div role="status" className="flex gap-3 rounded-sf bg-sf-subtle p-4 text-sm">
                <MailCheck className="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                <p>
                    <strong className="block">{t('Check your email')}</strong>
                    If there is an account for that address, we have sent a link to choose a new password. It works for one hour.
                </p>
            </div>
        );
    }

    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                if (!guard(form, { email: [rule.required(), rule.email(), rule.max(255)] })) return;
                form.post('/account/forgot-password', { preserveScroll: true });
            }}
            className="grid gap-4"
            noValidate
        >
            <TextField label={t('Email')} name="email" type="email" maxLength={255} autoComplete="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} error={form.errors.email} />
            <button type="submit" disabled={form.processing || !form.data.email.trim()} className="sf-btn sf-btn-primary sf-btn-solid !min-h-12 w-full">
                {form.processing && <Loader2 className="size-4 animate-spin" />} Send reset link
            </button>
        </form>
    );
}

function ResetForm({ action }: { action: string }) {
    const form = useForm({ password: '', password_confirmation: '' });

    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                if (!guard(form, { password: [rule.required(), rule.min(8), rule.max(100)], password_confirmation: [rule.required(), rule.same('password')] })) return;
                form.post(action, { preserveScroll: true, onFinish: () => form.setData({ password: '', password_confirmation: '' }) });
            }}
            className="grid gap-4"
            noValidate
        >
            <PasswordField label={t('New password')} name="password" autoComplete="new-password" value={form.data.password} onChange={(v) => form.setData('password', v)} error={form.errors.password} hint={t('At least 8 characters.')} />
            <PasswordField label={t('Confirm new password')} name="password_confirmation" autoComplete="new-password" value={form.data.password_confirmation} onChange={(v) => form.setData('password_confirmation', v)} />
            <button type="submit" disabled={form.processing} className="sf-btn sf-btn-primary sf-btn-solid !min-h-12 w-full">
                {form.processing && <Loader2 className="size-4 animate-spin" />} Save new password
            </button>
        </form>
    );
}

function RegisterForm({ next }: { next: string | null }) {
    const form = useForm({ name: '', email: '', phone: '', password: '', password_confirmation: '', next: next ?? '' });

    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                if (
                    !guard(form, {
                        name: [rule.required(), rule.min(2), rule.max(100)],
                        email: [rule.required(), rule.email(), rule.max(255)],
                        phone: [rule.phone()],
                        password: [rule.required(), rule.min(8), rule.max(100)],
                        password_confirmation: [rule.required(), rule.same('password')],
                    })
                )
                    return;
                form.post('/account/register', { preserveScroll: true, onFinish: () => form.setData({ ...form.data, password: '', password_confirmation: '' }) });
            }}
            className="grid gap-4"
            noValidate
        >
            <TextField label={t('Full name')} name="name" autoComplete="name" maxLength={100} value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} error={form.errors.name} />
            <TextField label={t('Email')} name="email" type="email" maxLength={255} autoComplete="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} error={form.errors.email} />
            <TextField
                label={t('Mobile number (optional)')}
                name="phone"
                type="tel"
                inputMode="numeric"
                maxLength={10}
                autoComplete="tel-national"
                value={form.data.phone}
                onChange={(e) => form.setData('phone', e.target.value.replace(/\D/g, ''))}
                error={form.errors.phone}
            />
            <PasswordField label={t('Password')} name="password" autoComplete="new-password" value={form.data.password} onChange={(v) => form.setData('password', v)} error={form.errors.password} hint={t('At least 8 characters.')} />
            <PasswordField label={t('Confirm password')} name="password_confirmation" autoComplete="new-password" value={form.data.password_confirmation} onChange={(v) => form.setData('password_confirmation', v)} />
            <button type="submit" disabled={form.processing} className="sf-btn sf-btn-primary sf-btn-solid !min-h-12 w-full">
                {form.processing && <Loader2 className="size-4 animate-spin" />} Create account
            </button>
        </form>
    );
}

/** A one-line confirmation, such as "Password changed", shown above the form. */
function FlashNote() {
    const flash = (usePage().props as { flash?: { success?: string | null } }).flash;

    return flash?.success ? (
        <p role="status" className="mb-5 flex items-center gap-2 rounded-sf bg-sf-subtle p-3 text-sm font-medium">
            <CheckCircle2 className="size-4 shrink-0" aria-hidden="true" /> {flash.success}
        </p>
    ) : null;
}

/** The login / sign-up panel with its switch and the "continue as guest" way out. */
function Panel({ props }: { props: CustomerAuthProps }) {
    const { context } = useStorefront();
    const auth = context.auth ?? { mode: 'login' as const, next: null, guestCheckout: true, fromCheckout: false };
    const register = auth.mode === 'register';
    const query = auth.next ? `?next=${encodeURIComponent(auth.next)}` : '';
    const recovery = auth.mode === 'forgot' || auth.mode === 'reset';

    if (recovery) {
        return (
            <div>
                <Link href={`/account/login${query}`} className="mb-6 inline-flex items-center gap-1.5 text-sm font-semibold text-sf-muted hover:text-sf-ink">
                    <ArrowLeft className="size-4" aria-hidden="true" />
                    {t('Back to log in')}
                </Link>
                <Heading level={1} className="!text-2xl">
                    {auth.mode === 'reset' ? 'Choose a new password' : 'Forgot your password?'}
                </Heading>
                <p className="mt-1.5 mb-6 text-sm text-sf-muted">{auth.mode === 'reset' ? 'Pick something at least 8 characters long. You will log in with it next.' : 'Enter your email and we will send you a link to choose a new one.'}</p>
                {auth.invalid && (
                    <p role="alert" className="mb-5 flex gap-2 rounded-sf bg-sf-subtle p-3 text-sm">
                        <TriangleAlert className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                        {t('That link has expired or was already used. Enter your email to get a new one.')}
                    </p>
                )}
                {auth.mode === 'reset' ? <ResetForm action={auth.resetAction ?? ''} /> : <ForgotForm sent={!!auth.sent} />}
            </div>
        );
    }

    return (
        <div>
            <FlashNote />
            <div role="tablist" aria-label={t('Log in or sign up')} className="mb-6 grid grid-cols-2 rounded-full bg-sf-subtle p-1 text-sm font-semibold">
                {[
                    ['login', 'Log in', '/account/login'],
                    ['register', 'Sign up', '/account/register'],
                ].map(([mode, label, href]) => (
                    <Link
                        key={mode}
                        href={`${href}${query}`}
                        role="tab"
                        aria-selected={auth.mode === mode}
                        className={cx('rounded-full px-4 py-2 text-center transition-colors', auth.mode === mode ? 'bg-sf-surface text-sf-ink shadow-sm' : 'text-sf-muted hover:text-sf-ink')}
                    >
                        {label}
                    </Link>
                ))}
            </div>

            <Heading level={1} className="!text-2xl">
                {register ? props.registerHeading || 'Create your account' : props.loginHeading || 'Welcome back'}
            </Heading>
            <p className="mt-1.5 mb-6 text-sm text-sf-muted">{register ? props.registerText || 'Track orders and check out faster next time.' : props.loginText || 'Log in to see your orders and saved addresses.'}</p>

            {register ? <RegisterForm next={auth.next} /> : <LoginForm next={auth.next} />}

            {auth.fromCheckout && auth.guestCheckout && (
                <div className="mt-6 border-t border-current/10 pt-6 text-center">
                    <p className="mb-3 text-sm text-sf-muted">{t('In a hurry? You do not need an account to buy.')}</p>
                    <SfButton link={{ kind: 'url', href: '/checkout' }} variant="secondary" className="w-full">
                        {t('Continue as guest')}
                    </SfButton>
                </div>
            )}
        </div>
    );
}

const perks = [
    { icon: PackageCheck, text: 'Follow every order from packing to delivery' },
    { icon: UserRound, text: 'Save addresses and check out in a few taps' },
    { icon: ShieldCheck, text: 'Your details stay private to this store' },
];

export function Split({ props }: BlockProps<CustomerAuthProps>) {
    return (
        <Container>
            <div className="grid overflow-hidden rounded-sf-lg border border-current/10 bg-sf-surface text-sf-ink shadow-sm md:grid-cols-[1fr_1.05fr]">
                <div data-bg="dark" className="relative isolate hidden min-h-[30rem] flex-col justify-end gap-6 bg-sf-dark p-8 text-sf-dark-ink md:flex" data-overlay>
                    {props.image?.url && <Img image={props.image} ratio="absolute inset-0 -z-10 h-full" className="!h-full opacity-70" />}
                    <div aria-hidden="true" className="absolute inset-0 -z-10 bg-linear-to-t from-black/75 via-black/30 to-black/10" />
                    <Eyebrow>{props.eyebrow}</Eyebrow>
                    <Heading level={2}>{props.sideHeading || 'Shopping, made simple'}</Heading>
                    <ul className="grid gap-3 text-sm text-white/90">
                        {perks.map(({ icon: Icon, text }) => (
                            <li key={text} className="flex items-center gap-3">
                                <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-white/15">
                                    <Icon className="size-4" />
                                </span>
                                {text}
                            </li>
                        ))}
                    </ul>
                </div>
                <div className="p-6 sm:p-10">
                    <Panel props={props} />
                </div>
            </div>
        </Container>
    );
}

export function Centered({ props }: BlockProps<CustomerAuthProps>) {
    return (
        <Container className="max-w-md">
            <div className="rounded-sf-lg border border-current/10 bg-sf-surface p-6 text-sf-ink shadow-md sm:p-8">
                <Panel props={props} />
            </div>
        </Container>
    );
}

export function Minimal({ props }: BlockProps<CustomerAuthProps>) {
    return (
        <Container className="max-w-sm">
            <Panel props={props} />
        </Container>
    );
}
