import { Head, Link, useForm } from '@inertiajs/react';
import { Banknote, Wallet } from 'lucide-react';

import { Section } from '@/components/admin/page-header';
import { SaveBar } from '@/components/admin/save-bar';
import { show as codShow } from '@/routes/cod';
import { update } from '@/routes/settings/payments';

export default function PaymentSettings({ customerAccounts }: { customerAccounts: string }) {
    const form = useForm({ customer_accounts: customerAccounts });

    return (
        <>
            <Head title="Payments" />
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    form.patch(update.url(), { preserveScroll: true });
                }}
                className="space-y-6"
            >
                <Section split title="Cash on delivery" description="Fee, limits, areas and protection from fake orders.">
                    <p className="text-sm text-muted-foreground">
                        Cash on delivery is now its own app, with order limits, area rules, blocked numbers and more.{' '}
                        <Link href={codShow.url()} className="font-medium text-brand underline">
                            Open the Cash on delivery app
                        </Link>
                    </p>
                </Section>

                <Section split title="Customer accounts" description="Whether shoppers can create an account to see their orders and save addresses.">
                    <div className="grid gap-2" role="radiogroup" aria-label="Customer accounts">
                        {[
                            ['optional', 'Guest checkout or account', 'Shoppers can buy as a guest, or log in or sign up first. Best for most stores.'],
                            ['required', 'Account required', 'Shoppers must log in or sign up before they can check out.'],
                            ['off', 'No accounts', 'Everyone checks out as a guest. The login and account pages are hidden.'],
                        ].map(([value, label, text]) => (
                            <label key={value} className="flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition-colors hover:bg-accent/40 has-[:checked]:border-brand has-[:checked]:bg-brand-soft/40 has-[:focus-visible]:ring-[3px] has-[:focus-visible]:ring-ring/50">
                                <input type="radio" name="customer_accounts" value={value} checked={form.data.customer_accounts === value} onChange={() => form.setData('customer_accounts', value)} className="mt-1 accent-[var(--brand)]" />
                                <span>
                                    <span className="block text-sm font-semibold">{label}</span>
                                    <span className="block text-sm text-muted-foreground">{text}</span>
                                </span>
                            </label>
                        ))}
                    </div>
                </Section>

                <Section split title="Online payments" description="Accept UPI, cards, netbanking and wallets with your own account.">
                    <ul className="grid gap-3">
                        {[
                            ['Razorpay', 'Use your own Razorpay API keys.'],
                            ['Cashfree', 'Use your own keys, or embedded Cashfree.'],
                        ].map(([name, text]) => (
                            <li key={name} className="flex items-center gap-3 rounded-xl border p-3">
                                <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-ink text-ink-foreground">
                                    {name === 'Razorpay' ? <Banknote className="size-5" /> : <Wallet className="size-5" />}
                                </span>
                                <div className="min-w-0 flex-1">
                                    <p className="font-semibold">{name}</p>
                                    <p className="text-sm text-muted-foreground">{text}</p>
                                </div>
                                <span className="shrink-0 rounded-full bg-muted px-2.5 py-1 text-[11px] font-semibold text-muted-foreground">Coming soon</span>
                            </li>
                        ))}
                    </ul>
                </Section>

                <SaveBar dirty={form.isDirty} processing={form.processing} onDiscard={() => form.reset()} label="Save changes" />
            </form>
        </>
    );
}
