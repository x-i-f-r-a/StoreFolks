import { Link, usePage } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { limitLines } from '@/lib/plan-limits';
import type { Limits } from '@/lib/plan-limits';
import { cn } from '@/lib/utils';
import { register } from '@/routes';

import { Container, SectionHeading } from './section';

export type LandingPlan = { key: string; name: string; blurb: string; popular?: boolean; features: string[]; limits: Limits; monthly: number; yearly: number };

const rupees = (paise: number) => `₹${(paise / 100).toLocaleString('en-IN', { maximumFractionDigits: 0 })}`;

export default function Pricing() {
    const { plans, trialDays, yearlyMonths, gst } = usePage<{ plans: LandingPlan[]; trialDays: number; yearlyMonths: number; gst: number }>().props;
    const [period, setPeriod] = useState<'monthly' | 'yearly'>('monthly');

    return (
        <section id="pricing" className="scroll-mt-20 py-20 sm:py-28">
            <Container>
                <SectionHeading
                    eyebrow="Pricing"
                    title="One flat price. We never take a cut of your sales."
                    description={`Try everything free for ${trialDays} days, no card needed. Then pick a plan. Every app is included.`}
                />

                <div role="radiogroup" aria-label="Billing period" className="mx-auto mt-8 flex w-fit rounded-full border p-1 text-sm">
                    {(['monthly', 'yearly'] as const).map((p) => (
                        <button
                            key={p}
                            type="button"
                            role="radio"
                            aria-checked={period === p}
                            onClick={() => setPeriod(p)}
                            className={cn('rounded-full px-5 py-2 font-semibold transition-colors', period === p ? 'bg-foreground text-background' : 'text-muted-foreground hover:text-foreground')}
                        >
                            {p === 'monthly' ? 'Monthly' : `Yearly · ${12 - yearlyMonths} months free`}
                        </button>
                    ))}
                </div>

                <div className="mx-auto mt-10 grid max-w-5xl gap-5 md:grid-cols-3">
                    {plans.map((p) => (
                        <div key={p.key} className={cn('relative flex flex-col rounded-3xl border bg-card p-7', p.popular && 'border-brand shadow-xl ring-2 ring-brand/30')}>
                            {p.popular && <span className="absolute -top-3 left-7 rounded-full bg-brand px-3 py-1 text-[11px] font-bold text-brand-foreground">Most popular</span>}
                            <h3 className="text-lg font-bold">{p.name}</h3>
                            <p className="mt-1 min-h-10 text-sm text-muted-foreground">{p.blurb}</p>
                            <p className="mt-5 flex items-baseline gap-1">
                                <span className="text-4xl font-extrabold tabular-nums">{rupees(period === 'monthly' ? p.monthly : p.yearly)}</span>
                                <span className="text-sm text-muted-foreground">/{period === 'monthly' ? 'month' : 'year'}</span>
                            </p>
                            <ul className="mt-6 space-y-2.5 border-y py-5 text-sm">
                                {limitLines(p.limits).map((l) => (
                                    <li key={l} className="flex gap-2 font-medium">
                                        <Check className="mt-0.5 size-4 shrink-0 text-brand" aria-hidden="true" />
                                        {l}
                                    </li>
                                ))}
                            </ul>
                            <ul className="mt-5 flex-1 space-y-3 text-sm">
                                {p.features.map((f) => (
                                    <li key={f} className="flex gap-2">
                                        <Check className="mt-0.5 size-4 shrink-0 text-brand" aria-hidden="true" />
                                        {f}
                                    </li>
                                ))}
                            </ul>
                            <Button asChild variant={p.popular ? 'default' : 'outline'} className="mt-8 h-11 rounded-full">
                                <Link href={register()}>Start {trialDays}-day free trial</Link>
                            </Button>
                        </div>
                    ))}
                </div>

                <p className="mt-6 text-center text-xs text-muted-foreground">Prices exclude GST ({gst}% is added when you pay). Orders over your monthly number are still taken: we will only ask you to move to a bigger plan. Payment gateway fees, if any, go to the gateway you choose, not to us.</p>
            </Container>
        </section>
    );
}
