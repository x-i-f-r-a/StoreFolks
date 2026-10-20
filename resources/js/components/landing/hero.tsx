import { Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    BadgeIndianRupee,
    Check,
    PackageCheck,
    TrendingUp,
} from 'lucide-react';

import { Button } from '@/components/ui/button';
import { dashboard, register } from '@/routes';

import PhoneMock, { mockThemes } from './phone-mock';
import { Container } from './section';

const perks = ['0% commission', '14 days free, no card', 'COD, UPI and shipping built in'];

export default function Hero() {
    const { auth, name } = usePage().props;

    return (
        <section className="relative overflow-hidden">
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-x-0 -top-24 -z-10 h-[40rem] bg-[radial-gradient(60%_60%_at_70%_30%,var(--brand-soft),transparent_70%)]"
            />
            <Container className="grid items-center gap-12 pt-8 pb-16 sm:pt-14 lg:grid-cols-[1.1fr_0.9fr] lg:pb-24">
                <div className="text-center lg:text-left">
                    <a
                        href="#apps"
                        className="inline-flex items-center gap-2 rounded-full border bg-background px-3 py-1.5 text-xs font-semibold shadow-xs"
                    >
                        <span className="rounded-full bg-brand px-2 py-0.5 text-[10px] font-bold text-brand-foreground uppercase">
                            New
                        </span>
                        Shiprocket, Delhivery, Meta Pixel and Shopify import are live
                        <ArrowRight className="size-3" />
                    </a>

                    <h1 className="mt-6 text-4xl leading-[1.05] font-extrabold tracking-tight text-balance sm:text-6xl">
                        Your store. Your money.{' '}
                        <span className="text-brand">Zero commission.</span>
                    </h1>
                    <p className="mx-auto mt-5 max-w-xl text-base text-pretty text-muted-foreground sm:text-lg lg:mx-0">
                        {name} is the India-first way to launch an online store in minutes. Take UPI, cards and cash on delivery, book Shiprocket or Delhivery from the order, send GST invoices, and move over from Shopify in one go.
                    </p>

                    <div className="mt-8 flex flex-col items-stretch justify-center gap-3 sm:flex-row lg:justify-start">
                        <Button
                            asChild
                            size="lg"
                            className="h-12 rounded-full px-7 text-base"
                        >
                            <Link href={auth.user ? dashboard() : register()}>
                                {auth.user
                                    ? 'Go to dashboard'
                                    : 'Start your store free'}
                                <ArrowRight />
                            </Link>
                        </Button>
                        <Button
                            asChild
                            size="lg"
                            variant="outline"
                            className="h-12 rounded-full px-7 text-base"
                        >
                            <a href="#features">See what is built in</a>
                        </Button>
                    </div>

                    <ul className="mt-6 flex flex-wrap justify-center gap-x-5 gap-y-2 text-sm font-medium text-muted-foreground lg:justify-start">
                        {perks.map((p) => (
                            <li key={p} className="flex items-center gap-1.5">
                                <Check className="size-4 text-brand" />
                                {p}
                            </li>
                        ))}
                    </ul>
                </div>

                <div className="relative mx-auto w-full max-w-md">
                    <div className="mx-auto w-[58%] animate-float sm:w-[52%]">
                        <PhoneMock theme={mockThemes.fashion} />
                    </div>

                    <div className="absolute top-[8%] -left-1 w-44 rounded-2xl border bg-card p-3 shadow-xl sm:-left-6 sm:w-52">
                        <div className="flex items-center gap-2 text-xs font-semibold text-muted-foreground">
                            <span className="flex size-7 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                                <BadgeIndianRupee className="size-4" />
                            </span>
                            Today&apos;s sales
                        </div>
                        <p className="mt-2 text-xl font-extrabold">₹48,260</p>
                        <p className="flex items-center gap-1 text-xs font-semibold text-emerald-600">
                            <TrendingUp className="size-3" /> 100% is yours
                        </p>
                    </div>

                    <div className="absolute right-0 bottom-[14%] w-44 rounded-2xl border bg-card p-3 shadow-xl sm:-right-4 sm:w-52">
                        <div className="flex items-center gap-2 text-xs font-semibold text-muted-foreground">
                            <span className="flex size-7 items-center justify-center rounded-lg bg-brand-soft text-brand">
                                <PackageCheck className="size-4" />
                            </span>
                            Order #1042
                        </div>
                        <p className="mt-2 text-sm font-bold">
                            Shipped via Delhivery
                        </p>
                        <p className="text-xs text-muted-foreground">
                            COD · GST invoice sent
                        </p>
                    </div>
                </div>
            </Container>
        </section>
    );
}
