import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, Check, Loader2 } from 'lucide-react';
import { useState } from 'react';

import InputError from '@/components/input-error';
import Logo from '@/components/landing/logo';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { logout } from '@/routes';
import { store } from '@/routes/onboarding';
import { Select } from '@/components/admin/select';

type Options = {
    sellingStages: Record<string, string>;
    categories: Record<string, string>;
    revenueBands: Record<string, string>;
    states: string[];
};

type FormData = {
    selling_stage: string;
    category: string;
    revenue_band: string;
    name: string;
    slug: string;
    phone: string;
    legal_name: string;
    gstin: string;
    address_line: string;
    city: string;
    state: string;
    pincode: string;
};

const steps = ['About you', 'Your store', 'Business details'];

const stepFields: Record<number, (keyof FormData)[]> = {
    0: ['selling_stage', 'category', 'revenue_band'],
    1: ['name', 'slug'],
    2: ['phone', 'legal_name', 'gstin', 'address_line', 'city', 'state', 'pincode'],
};

const slugify = (value: string) =>
    value
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 30);

function OptionCard({
    selected,
    onClick,
    children,
}: {
    selected: boolean;
    onClick: () => void;
    children: React.ReactNode;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={selected}
            className={cn(
                'flex min-h-12 w-full items-center justify-between gap-3 rounded-xl bg-card shadow-card px-4 py-3 text-left text-sm font-semibold transition-all',
                selected
                    ? 'border-brand bg-brand-soft ring-2 ring-brand/30'
                    : 'hover:border-brand/50',
            )}
        >
            {children}
            {selected && <Check className="size-4 shrink-0 text-brand" />}
        </button>
    );
}

export default function Onboarding({
    options,
    storeDomain,
}: {
    options: Options;
    storeDomain: string;
}) {
    const { name: appName, auth } = usePage().props;
    const [step, setStep] = useState(0);
    const [slugTouched, setSlugTouched] = useState(false);
    const [clientErrors, setClientErrors] = useState<string>('');

    const form = useForm<FormData>({
        selling_stage: '',
        category: '',
        revenue_band: '',
        name: '',
        slug: '',
        phone: '',
        legal_name: '',
        gstin: '',
        address_line: '',
        city: '',
        state: '',
        pincode: '',
    });

    const canContinue = () => {
        if (step === 0) {
            return Boolean(
                form.data.selling_stage &&
                form.data.category &&
                form.data.revenue_band,
            );
        }

        if (step === 1) {
            return form.data.name.trim().length >= 2 && form.data.slug.length >= 3;
        }

        return true;
    };

    const next = () => {
        if (!canContinue()) {
            setClientErrors('Please complete the required fields to continue.');

            return;
        }

        setClientErrors('');
        setStep((s) => Math.min(s + 1, steps.length - 1));
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();

        if (step < steps.length - 1) {
            next();

            return;
        }

        form.post(store.url(), {
            onError: (errors) => {
                const first = Object.keys(stepFields).find((s) =>
                    stepFields[Number(s)].some((f) => errors[f]),
                );

                if (first !== undefined) {
                    setStep(Number(first));
                }
            },
        });
    };

    const progress = ((step + 1) / steps.length) * 100;

    return (
        <>
            <Head title="Set up your store" />
            <div className="flex min-h-svh flex-col bg-cream">
                <header className="flex h-16 items-center justify-between px-4 sm:px-8">
                    <Logo />
                    <Link
                        href={logout()}
                        method="post"
                        as="button"
                        className="text-sm font-medium text-muted-foreground hover:text-foreground"
                    >
                        Log out
                    </Link>
                </header>

                <main className="mx-auto flex w-full max-w-xl flex-1 flex-col px-4 pt-4 pb-10 sm:pt-10">
                    <div className="mb-8">
                        <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground">
                            <span>
                                Step {step + 1} of {steps.length}
                            </span>
                            <span>{steps[step]}</span>
                        </div>
                        <div
                            className="mt-2 h-1.5 overflow-hidden rounded-full bg-border"
                            role="progressbar"
                            aria-valuemin={0}
                            aria-valuemax={100}
                            aria-valuenow={Math.round(progress)}
                        >
                            <div
                                className="h-full rounded-full bg-brand transition-all duration-300"
                                style={{ width: `${progress}%` }}
                            />
                        </div>
                    </div>

                    <form onSubmit={submit} className="flex flex-1 flex-col">
                        {step === 0 && (
                            <div className="space-y-8">
                                <div>
                                    <h1 className="text-2xl font-extrabold tracking-tight sm:text-3xl">
                                        Welcome{auth.user ? `, ${auth.user.name.split(' ')[0]}` : ''}!
                                    </h1>
                                    <p className="mt-2 text-muted-foreground">
                                        A few quick questions help us set up{' '}
                                        {appName} for you. You can change
                                        everything later.
                                    </p>
                                </div>

                                <fieldset className="space-y-3">
                                    <legend className="mb-3 font-bold">
                                        Are you already selling?
                                    </legend>
                                    {Object.entries(options.sellingStages).map(
                                        ([key, label]) => (
                                            <OptionCard
                                                key={key}
                                                selected={form.data.selling_stage === key}
                                                onClick={() => form.setData('selling_stage', key)}
                                            >
                                                {label}
                                            </OptionCard>
                                        ),
                                    )}
                                    <InputError message={form.errors.selling_stage} />
                                </fieldset>

                                <fieldset>
                                    <legend className="mb-3 font-bold">
                                        What will you sell?
                                    </legend>
                                    <div className="flex flex-wrap gap-2">
                                        {Object.entries(options.categories).map(
                                            ([key, label]) => (
                                                <button
                                                    key={key}
                                                    type="button"
                                                    aria-pressed={form.data.category === key}
                                                    onClick={() => form.setData('category', key)}
                                                    className={cn(
                                                        'min-h-10 rounded-full border bg-card px-4 text-sm font-semibold transition-all',
                                                        form.data.category === key
                                                            ? 'border-brand bg-brand text-brand-foreground'
                                                            : 'hover:border-brand/50',
                                                    )}
                                                >
                                                    {label}
                                                </button>
                                            ),
                                        )}
                                    </div>
                                    <InputError className="mt-2" message={form.errors.category} />
                                </fieldset>

                                <fieldset className="space-y-3">
                                    <legend className="mb-3 font-bold">
                                        What are your monthly sales?
                                    </legend>
                                    {Object.entries(options.revenueBands).map(
                                        ([key, label]) => (
                                            <OptionCard
                                                key={key}
                                                selected={form.data.revenue_band === key}
                                                onClick={() => form.setData('revenue_band', key)}
                                            >
                                                {label}
                                            </OptionCard>
                                        ),
                                    )}
                                    <InputError message={form.errors.revenue_band} />
                                </fieldset>
                            </div>
                        )}

                        {step === 1 && (
                            <div className="space-y-6">
                                <div>
                                    <h1 className="text-2xl font-extrabold tracking-tight sm:text-3xl">
                                        Name your store
                                    </h1>
                                    <p className="mt-2 text-muted-foreground">
                                        This is what customers will see. You can
                                        connect your own domain later.
                                    </p>
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="name">Store name</Label>
                                    <Input
                                        id="name"
                                        autoFocus
                                        autoComplete="organization"
                                        placeholder="e.g. Kora & Co."
                                        className="h-12 text-base"
                                        value={form.data.name}
                                        maxLength={60}
                                        onChange={(e) => {
                                            form.setData((d) => ({
                                                ...d,
                                                name: e.target.value,
                                                slug: slugTouched ? d.slug : slugify(e.target.value),
                                            }));
                                        }}
                                    />
                                    <InputError message={form.errors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="slug">Store address</Label>
                                    <div className="flex h-12 items-center overflow-hidden rounded-md border bg-background focus-within:ring-[3px] focus-within:ring-ring/50">
                                        <input
                                            id="slug"
                                            value={form.data.slug}
                                            onChange={(e) => {
                                                setSlugTouched(true);
                                                form.setData('slug', slugify(e.target.value));
                                            }}
                                            autoCapitalize="none"
                                            autoCorrect="off"
                                            spellCheck={false}
                                            placeholder="your-store"
                                            className="h-full min-w-0 flex-1 bg-transparent px-3 text-base outline-none"
                                        />
                                        <span className="truncate border-l bg-muted px-3 py-3 text-sm text-muted-foreground">
                                            .{storeDomain}
                                        </span>
                                    </div>
                                    <InputError message={form.errors.slug} />
                                </div>
                            </div>
                        )}

                        {step === 2 && (
                            <div className="space-y-6">
                                <div>
                                    <h1 className="text-2xl font-extrabold tracking-tight sm:text-3xl">
                                        Business details
                                    </h1>
                                    <p className="mt-2 text-muted-foreground">
                                        Used for invoices and shipping. All
                                        optional now, add them later in
                                        settings.
                                    </p>
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="phone">Mobile number</Label>
                                    <div className="flex h-12 items-center overflow-hidden rounded-md border bg-background focus-within:ring-[3px] focus-within:ring-ring/50">
                                        <span className="border-r bg-muted px-3 py-3 text-sm text-muted-foreground">
                                            +91
                                        </span>
                                        <input
                                            id="phone"
                                            type="tel"
                                            inputMode="numeric"
                                            autoComplete="tel-national"
                                            maxLength={10}
                                            value={form.data.phone}
                                            onChange={(e) =>
                                                form.setData('phone', e.target.value.replace(/\D/g, ''))
                                            }
                                            className="h-full min-w-0 flex-1 bg-transparent px-3 text-base outline-none"
                                        />
                                    </div>
                                    <InputError message={form.errors.phone} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="legal_name">Legal business name</Label>
                                    <Input
                                        id="legal_name"
                                        className="h-12 text-base"
                                        value={form.data.legal_name}
                                        onChange={(e) => form.setData('legal_name', e.target.value)}
                                    />
                                    <InputError message={form.errors.legal_name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="gstin">GSTIN</Label>
                                    <Input
                                        id="gstin"
                                        className="h-12 text-base uppercase"
                                        maxLength={15}
                                        placeholder="22AAAAA0000A1Z5"
                                        value={form.data.gstin}
                                        onChange={(e) => form.setData('gstin', e.target.value.toUpperCase())}
                                    />
                                    <InputError message={form.errors.gstin} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="address_line">Address</Label>
                                    <Input
                                        id="address_line"
                                        autoComplete="street-address"
                                        className="h-12 text-base"
                                        value={form.data.address_line}
                                        onChange={(e) => form.setData('address_line', e.target.value)}
                                    />
                                    <InputError message={form.errors.address_line} />
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="city">City</Label>
                                        <Input
                                            id="city"
                                            autoComplete="address-level2"
                                            className="h-12 text-base"
                                            value={form.data.city}
                                            onChange={(e) => form.setData('city', e.target.value)}
                                        />
                                        <InputError message={form.errors.city} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="pincode">PIN code</Label>
                                        <Input
                                            id="pincode"
                                            inputMode="numeric"
                                            autoComplete="postal-code"
                                            maxLength={6}
                                            className="h-12 text-base"
                                            value={form.data.pincode}
                                            onChange={(e) =>
                                                form.setData('pincode', e.target.value.replace(/\D/g, ''))
                                            }
                                        />
                                        <InputError message={form.errors.pincode} />
                                    </div>
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="state">State</Label>
                                    <Select id="state" placeholder="Select your state" options={options.states.map((s) => ({ value: s, label: s }))} value={form.data.state || null} onChange={(v) => form.setData('state', v ?? '')} />
                                    <InputError message={form.errors.state} />
                                </div>
                            </div>
                        )}

                        <div className="mt-auto pt-10">
                            {clientErrors && (
                                <p role="alert" className="mb-3 text-sm text-destructive">
                                    {clientErrors}
                                </p>
                            )}
                            <div className="flex items-center gap-3">
                                {step > 0 && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="lg"
                                        className="h-12 rounded-full px-5"
                                        onClick={() => {
                                            setClientErrors('');
                                            setStep(step - 1);
                                        }}
                                    >
                                        <ArrowLeft />
                                        Back
                                    </Button>
                                )}
                                <Button
                                    type="submit"
                                    size="lg"
                                    disabled={form.processing}
                                    className="h-12 flex-1 rounded-full text-base"
                                >
                                    {form.processing && <Loader2 className="animate-spin" />}
                                    {step < steps.length - 1 ? (
                                        <>
                                            Continue
                                            <ArrowRight />
                                        </>
                                    ) : (
                                        'Create my store'
                                    )}
                                </Button>
                            </div>
                        </div>
                    </form>
                </main>
            </div>
        </>
    );
}
