import { Link, usePage } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';

import { navLinks } from './header';
import Logo from './logo';
import { Container } from './section';

export function FinalCta() {
    const { auth } = usePage().props;

    return (
        <section className="px-4 py-20 sm:px-6 sm:py-28">
            <div className="relative mx-auto max-w-6xl overflow-hidden rounded-[2rem] bg-ink px-6 py-14 text-center text-ink-foreground sm:px-12 sm:py-20">
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -top-24 left-1/2 size-96 -translate-x-1/2 rounded-full bg-brand/30 blur-3xl"
                />
                <h2 className="relative mx-auto max-w-2xl text-3xl font-extrabold tracking-tight text-balance sm:text-5xl">
                    Ready to build a store you fully own?
                </h2>
                <p className="relative mx-auto mt-4 max-w-xl text-ink-foreground/70">
                    Set up in minutes. No commission on sales, ever.
                </p>
                <div className="relative mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                    <Button
                        asChild
                        size="lg"
                        className="h-12 rounded-full px-8 text-base"
                    >
                        <Link href={auth.user ? dashboard() : register()}>
                            {auth.user ? 'Go to dashboard' : 'Start free'}
                            <ArrowRight />
                        </Link>
                    </Button>
                </div>
            </div>
        </section>
    );
}

export function Footer() {
    const { name } = usePage().props;

    return (
        <footer className="border-t bg-cream">
            <Container className="grid gap-10 py-12 md:grid-cols-[1.5fr_1fr_1fr]">
                <div>
                    <Logo />
                    <p className="mt-4 max-w-xs text-sm text-muted-foreground">
                        The India-first way to build, run and grow your online
                        store. Keep what you earn.
                    </p>
                </div>
                <nav aria-label="Explore">
                    <h4 className="text-sm font-bold">Explore</h4>
                    <ul className="mt-4 space-y-2 text-sm text-muted-foreground">
                        {navLinks.map((l) => (
                            <li key={l.href}>
                                <a
                                    href={l.href}
                                    className="hover:text-foreground"
                                >
                                    {l.label}
                                </a>
                            </li>
                        ))}
                    </ul>
                </nav>
                <nav aria-label="Account">
                    <h4 className="text-sm font-bold">Account</h4>
                    <ul className="mt-4 space-y-2 text-sm text-muted-foreground">
                        <li>
                            <Link href={login()} className="hover:text-foreground">
                                Log in
                            </Link>
                        </li>
                        <li>
                            <Link
                                href={register()}
                                className="hover:text-foreground"
                            >
                                Create a store
                            </Link>
                        </li>
                    </ul>
                </nav>
            </Container>
            <div className="border-t">
                <Container className="py-6 text-xs text-muted-foreground">
                    © {new Date().getFullYear()} {name}. Made in India.
                </Container>
            </div>
        </footer>
    );
}
