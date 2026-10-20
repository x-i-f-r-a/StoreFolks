import { Head, router, useForm } from '@inertiajs/react';
import { CheckCircle2, Clock, RefreshCw, ShieldCheck, XCircle } from 'lucide-react';
import { useEffect, useState } from 'react';

import { Field } from '@/components/admin/field';
import { PageContainer, PageHeader, Section } from '@/components/admin/page-header';
import { Select } from '@/components/admin/select';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { create, link, refresh } from '@/routes/pay';

type Stage = 'kyc' | 'review' | 'active' | 'rejected' | 'suspended' | null;

type Props = {
    available: boolean;
    live: boolean;
    stage: Stage;
    email: string;
    phone: string;
    types: string[];
    states: string[];
};

const caps = (v: string) => v.toUpperCase().replace(/\s/g, '');

function Verify() {
    const [src, setSrc] = useState<string | null>(null);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        let cancelled = false;

        fetch(link.url(), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
            .then(async (res) => {
                const body = await res.json();

                if (cancelled) return;
                res.ok ? setSrc(body.link) : setError(body.message ?? 'We could not load the verification page.');
            })
            .catch(() => !cancelled && setError('We could not load the verification page.'));

        return () => {
            cancelled = true;
        };
    }, []);

    if (error) return <p role="alert" className="text-sm text-destructive">{error}</p>;
    if (!src) return <p className="text-sm text-muted-foreground">Loading the verification page…</p>;

    // Cashfree's own page, shown here so you never leave your dashboard. It lasts an hour; reload for a fresh one.
    return <iframe title="Verify your business with Cashfree" src={src} className="h-[44rem] w-full rounded-lg border" />;
}

function Status({ stage }: { stage: Exclude<Stage, null> }) {
    const info = {
        kyc: { icon: Clock, tone: 'text-warning', title: 'One more step: verify your business', body: 'Confirm your email and finish the identity check below. Cashfree usually approves within a day.' },
        review: { icon: Clock, tone: 'text-info', title: 'Cashfree is reviewing your details', body: 'You will be able to take payments as soon as they approve. Check again in a little while.' },
        active: { icon: CheckCircle2, tone: 'text-success', title: 'You can take online payments', body: 'Shoppers now see UPI, cards and netbanking at checkout. Cashfree pays the money straight into your bank account.' },
        rejected: { icon: XCircle, tone: 'text-destructive', title: 'Cashfree could not approve this business', body: 'Contact us and we will help you with Cashfree. Meanwhile you can use cash on delivery or connect your own Razorpay or Cashfree account.' },
        suspended: { icon: XCircle, tone: 'text-destructive', title: 'Your payment account is on hold', body: 'Cashfree has paused it. Contact us and we will help sort it out.' },
    }[stage];
    const Icon = info.icon;

    return (
        <Section>
            <div className="flex items-start gap-3">
                <Icon className={`mt-0.5 size-6 shrink-0 ${info.tone}`} aria-hidden="true" />
                <div className="grow">
                    <h2 className="font-semibold">{info.title}</h2>
                    <p className="mt-0.5 text-sm text-muted-foreground">{info.body}</p>
                </div>
                {stage !== 'active' && stage !== 'rejected' && (
                    <Button variant="outline" size="sm" onClick={() => router.post(refresh.url(), {}, { preserveScroll: true })}>
                        <RefreshCw /> Check status
                    </Button>
                )}
            </div>
        </Section>
    );
}

export default function StorefolksPay({ available, live, stage, email, phone, types, states }: Props) {
    const form = useForm({
        email, phone, legal_name: '', business_type: 'Proprietorship', pan: '', gstin: '', address: '', city: '', state: '', pincode: '',
        account_number: '', ifsc: '', signatory: '', signatory_pan: '', agree: false,
    });
    const set = (key: keyof typeof form.data, value: string | boolean) => form.setData(key as never, value as never);
    const err = form.errors as Record<string, string>;

    return (
        <>
            <Head title="StoreFolks Pay" />
            <PageContainer narrow>
                <PageHeader
                    eyebrow="Payments"
                    title="StoreFolks Pay"
                    description="No payment account yet? Open one here. Your business gets its own Cashfree account, and Cashfree pays you directly. We take no commission."
                />

                {!available && (
                    <Section>
                        <p className="text-sm text-muted-foreground">StoreFolks Pay is not switched on for this platform yet. Meanwhile, connect your own Razorpay or Cashfree account in Apps, or take cash on delivery.</p>
                    </Section>
                )}

                {available && !live && (
                    <p className="rounded-lg bg-warning-soft px-3 py-2 text-sm text-warning">Test mode: no real money moves and Cashfree does not do a real check.</p>
                )}

                {available && stage && <Status stage={stage} />}
                {available && stage === 'kyc' && (
                    <Section title="Verify your business" description="This is Cashfree's own secure page. Your documents go to them, not to us.">
                        <Verify />
                    </Section>
                )}

                {available && !stage && (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post(create.url(), { preserveScroll: true });
                        }}
                        className="space-y-6"
                    >
                        <Section title="Your business" description="As it appears on your PAN. We pass this to Cashfree to open your account and do not keep your PAN or bank details." split>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field label="Registered business name" htmlFor="legal_name" error={err.legal_name} required className="sm:col-span-2">
                                    <Input id="legal_name" value={form.data.legal_name} onChange={(e) => set('legal_name', e.target.value)} autoComplete="organization" />
                                </Field>
                                <Field label="Business type" htmlFor="business_type" error={err.business_type} required>
                                    <Select id="business_type" options={types.map((t) => ({ value: t, label: t }))} value={form.data.business_type} onChange={(v) => set('business_type', v ?? '')} />
                                </Field>
                                <Field label="Business PAN" htmlFor="pan" error={err.pan} required hint="For a person selling in their own name, use their PAN.">
                                    <Input id="pan" value={form.data.pan} maxLength={10} onChange={(e) => set('pan', caps(e.target.value))} autoComplete="off" />
                                </Field>
                                <Field label="GSTIN (if registered)" htmlFor="gstin" error={err.gstin} className="sm:col-span-2">
                                    <Input id="gstin" value={form.data.gstin} maxLength={15} onChange={(e) => set('gstin', caps(e.target.value))} autoComplete="off" />
                                </Field>
                                <Field label="Address" htmlFor="address" error={err.address} required className="sm:col-span-2">
                                    <Input id="address" value={form.data.address} onChange={(e) => set('address', e.target.value)} autoComplete="street-address" />
                                </Field>
                                <Field label="City" htmlFor="city" error={err.city} required>
                                    <Input id="city" value={form.data.city} onChange={(e) => set('city', e.target.value)} autoComplete="address-level2" />
                                </Field>
                                <Field label="State" htmlFor="state" error={err.state} required>
                                    <Select id="state" options={states.map((s) => ({ value: s, label: s }))} value={form.data.state || null} onChange={(v) => set('state', v ?? '')} />
                                </Field>
                                <Field label="PIN code" htmlFor="pincode" error={err.pincode} required>
                                    <Input id="pincode" inputMode="numeric" maxLength={6} value={form.data.pincode} onChange={(e) => set('pincode', e.target.value.replace(/\D/g, ''))} autoComplete="postal-code" />
                                </Field>
                            </div>
                        </Section>

                        <Section title="Where you get paid" description="Cashfree sends your sales to this bank account." split>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field label="Account number" htmlFor="account_number" error={err.account_number} required>
                                    <Input id="account_number" inputMode="numeric" value={form.data.account_number} onChange={(e) => set('account_number', e.target.value.replace(/\D/g, ''))} autoComplete="off" />
                                </Field>
                                <Field label="IFSC" htmlFor="ifsc" error={err.ifsc} required>
                                    <Input id="ifsc" maxLength={11} value={form.data.ifsc} onChange={(e) => set('ifsc', caps(e.target.value))} autoComplete="off" />
                                </Field>
                            </div>
                        </Section>

                        <Section title="Who signs for the business" description="The owner or a director." split>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field label="Full name" htmlFor="signatory" error={err.signatory} required>
                                    <Input id="signatory" value={form.data.signatory} onChange={(e) => set('signatory', e.target.value)} autoComplete="name" />
                                </Field>
                                <Field label="Their PAN" htmlFor="signatory_pan" error={err.signatory_pan} required>
                                    <Input id="signatory_pan" maxLength={10} value={form.data.signatory_pan} onChange={(e) => set('signatory_pan', caps(e.target.value))} autoComplete="off" />
                                </Field>
                                <Field label="Email" htmlFor="email" error={err.email} required hint="Cashfree sends a confirmation link here.">
                                    <Input id="email" type="email" value={form.data.email} onChange={(e) => set('email', e.target.value)} autoComplete="email" />
                                </Field>
                                <Field label="Mobile number" htmlFor="phone" error={err.phone} required>
                                    <Input id="phone" inputMode="numeric" maxLength={10} value={form.data.phone} onChange={(e) => set('phone', e.target.value.replace(/\D/g, ''))} autoComplete="tel-national" />
                                </Field>
                            </div>
                        </Section>

                        <div className="grid gap-3">
                            <label className="flex items-start gap-2 text-sm">
                                <Checkbox checked={form.data.agree} onCheckedChange={(v) => set('agree', v === true)} className="mt-0.5" />
                                <span>These details are correct, and I agree to Cashfree's terms for accepting payments.</span>
                            </label>
                            {err.agree && <p role="alert" className="text-sm text-destructive">{err.agree}</p>}
                            <div>
                                <Button type="submit" disabled={form.processing}>
                                    <ShieldCheck /> Open my payment account
                                </Button>
                            </div>
                        </div>
                    </form>
                )}
            </PageContainer>
        </>
    );
}
