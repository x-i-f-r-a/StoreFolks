import { Link, usePage } from '@inertiajs/react';
import { Menu } from 'lucide-react';
import { useEffect, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
import { cn } from '@/lib/utils';
import { dashboard, login, register } from '@/routes';

import Logo from './logo';
import { Container } from './section';

export const navLinks = [
    { label: 'Features', href: '/#features' },
    { label: 'Templates', href: '/#templates' },
    { label: 'Apps', href: '/#apps' },
    { label: 'Pricing', href: '/#pricing' },
    { label: 'What is new', href: '/#whats-new' },
    { label: 'FAQ', href: '/#faq' },
    { label: 'Docs', href: '/docs' },
];

export default function Header() {
    const { auth } = usePage().props;
    const [scrolled, setScrolled] = useState(false);
    const [open, setOpen] = useState(false);

    useEffect(() => {
        const onScroll = () => setScrolled(window.scrollY > 8);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });

        return () => window.removeEventListener('scroll', onScroll);
    }, []);

    return (
        <header className={cn('sticky top-0 z-40 w-full transition-colors', scrolled ? 'border-b bg-background/80 backdrop-blur-lg' : 'bg-transparent')}>
            <Container className="flex h-16 items-center justify-between gap-4">
                <Link href="/" aria-label="Home">
                    <Logo />
                </Link>

                <nav className="hidden items-center gap-1 lg:flex">
                    {navLinks.map((l) => (
                        <a key={l.href} href={l.href} className="rounded-full px-3 py-2 text-sm font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground">
                            {l.label}
                        </a>
                    ))}
                </nav>

                <div className="hidden items-center gap-2 lg:flex">
                    {auth.user ? (
                        <Button asChild className="rounded-full">
                            <Link href={dashboard()}>Dashboard</Link>
                        </Button>
                    ) : (
                        <>
                            <Button asChild variant="ghost" className="rounded-full">
                                <Link href={login()}>Log in</Link>
                            </Button>
                            <Button asChild className="rounded-full">
                                <Link href={register()}>Start free</Link>
                            </Button>
                        </>
                    )}
                </div>

                <Sheet open={open} onOpenChange={setOpen}>
                    <SheetTrigger asChild>
                        <Button variant="ghost" size="icon" className="lg:hidden" aria-label="Open menu">
                            <Menu className="size-5" />
                        </Button>
                    </SheetTrigger>
                    <SheetContent side="right" className="w-[85%] max-w-sm p-6">
                        <SheetTitle className="sr-only">Menu</SheetTitle>
                        <SheetDescription className="sr-only">Site navigation</SheetDescription>
                        <Logo />
                        <nav className="mt-8 flex flex-col gap-1">
                            {navLinks.map((l) => (
                                <a key={l.href} href={l.href} onClick={() => setOpen(false)} className="rounded-xl px-3 py-3 text-lg font-semibold hover:bg-accent">
                                    {l.label}
                                </a>
                            ))}
                        </nav>
                        <div className="mt-8 flex flex-col gap-3">
                            {auth.user ? (
                                <Button asChild size="lg" className="h-12 rounded-full">
                                    <Link href={dashboard()}>Dashboard</Link>
                                </Button>
                            ) : (
                                <>
                                    <Button asChild size="lg" className="h-12 rounded-full">
                                        <Link href={register()}>Start free</Link>
                                    </Button>
                                    <Button asChild size="lg" variant="outline" className="h-12 rounded-full">
                                        <Link href={login()}>Log in</Link>
                                    </Button>
                                </>
                            )}
                        </div>
                    </SheetContent>
                </Sheet>
            </Container>
        </header>
    );
}
