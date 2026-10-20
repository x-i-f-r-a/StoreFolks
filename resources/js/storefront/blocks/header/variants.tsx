import { Search } from 'lucide-react';
import { useState } from 'react';

import { LocaleSwitcher } from '../../components/locale-switcher';
import { WishlistButton } from '../../components/wishlist';
import { Container } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { HeaderProps } from './parts';
import { AccountButton, CartButton, DesktopNav, Logo, MenuButton, MenuDrawer, SearchForm } from './parts';

const bar = 'sticky top-0 z-30 border-b border-current/10 bg-sf-surface/95 text-sf-ink backdrop-blur-md';

/** Logo, a wide search bar and the bag, with the menu on a second row. The familiar store layout. */
export function Classic({ props }: BlockProps<HeaderProps>) {
    const [open, setOpen] = useState(false);

    return (
        <header className={bar}>
            <Container className="flex h-16 items-center gap-3 lg:h-[4.5rem] lg:gap-8">
                <MenuButton onClick={() => setOpen(true)} className="-ml-2 lg:hidden" />
                <Logo props={props} className="max-lg:mr-auto" />
                {props.showSearch !== false && <SearchForm placeholder={props.searchPlaceholder} className="mx-auto hidden w-full max-w-xl lg:block" />}
                <div className="ml-auto flex shrink-0 items-center">
                    <LocaleSwitcher className="max-lg:hidden" />
                    <WishlistButton />
                    <AccountButton />
                    <CartButton />
                </div>
            </Container>
            {props.links.length > 0 && (
                <nav aria-label="Main" className="hidden border-t border-current/10 lg:block">
                    <Container>
                        <DesktopNav links={props.links} className="-ml-3.5" />
                    </Container>
                </nav>
            )}
            <MenuDrawer props={props} open={open} onClose={() => setOpen(false)} />
        </header>
    );
}

/** Logo in the middle, menu centred beneath, quiet and editorial. */
export function Centered({ props }: BlockProps<HeaderProps>) {
    const [open, setOpen] = useState(false);

    return (
        <header className={bar}>
            <Container className="relative flex h-16 items-center justify-center lg:h-auto lg:flex-col lg:gap-1 lg:pt-5 lg:pb-1">
                <MenuButton onClick={() => setOpen(true)} className="absolute left-2 lg:hidden" />
                <Logo props={props} className="lg:[&_span]:text-3xl" />
                <div className="absolute right-2 flex items-center lg:top-4 lg:right-6">
                    {props.showSearch !== false && (
                        <a href="/search" aria-label="Search" className="hidden size-11 items-center justify-center rounded-full hover:bg-sf-subtle lg:inline-flex">
                            <Search className="size-5" />
                        </a>
                    )}
                    <LocaleSwitcher className="max-lg:hidden" />
                    <WishlistButton />
                    <AccountButton />
                    <CartButton />
                </div>
            </Container>
            {props.links.length > 0 && (
                <nav aria-label="Main" className="hidden lg:block">
                    <Container>
                        <DesktopNav links={props.links} className="justify-center" />
                    </Container>
                </nav>
            )}
            <MenuDrawer props={props} open={open} onClose={() => setOpen(false)} />
        </header>
    );
}

/** One row: logo, a full-width mega menu with a featured image, search and bag. */
export function Mega({ props }: BlockProps<HeaderProps>) {
    const [open, setOpen] = useState(false);

    return (
        <header className={`${bar} relative`}>
            <Container className="flex h-16 items-center gap-4 lg:h-20 lg:gap-6">
                <MenuButton onClick={() => setOpen(true)} className="-ml-2 lg:hidden" />
                <Logo props={props} className="max-lg:mr-auto" />
                <nav aria-label="Main" className="hidden lg:block">
                    <DesktopNav links={props.links} mega className="ml-4" />
                </nav>
                <div className="ml-auto flex items-center gap-2">
                    {props.showSearch !== false && <SearchForm placeholder={props.searchPlaceholder} className="hidden w-60 xl:block" />}
                    <LocaleSwitcher className="max-lg:hidden" />
                    <WishlistButton />
                    <AccountButton />
                    <CartButton />
                </div>
            </Container>
            <MenuDrawer props={props} open={open} onClose={() => setOpen(false)} />
        </header>
    );
}

/** Just the logo and a menu button. Clean, with everything in the drawer. */
export function Minimal({ props }: BlockProps<HeaderProps>) {
    const [open, setOpen] = useState(false);

    return (
        <header className={bar}>
            <Container className="relative flex h-14 items-center justify-between gap-4 lg:h-16">
                <MenuButton onClick={() => setOpen(true)} className="-ml-2" />
                <Logo props={props} className="absolute left-1/2 max-w-[50%] -translate-x-1/2 truncate" />
                <div className="flex shrink-0 items-center">
                    <LocaleSwitcher className="max-lg:hidden" />
                    <WishlistButton />
                    <AccountButton />
                    <CartButton />
                </div>
            </Container>
            <MenuDrawer props={props} open={open} onClose={() => setOpen(false)} />
        </header>
    );
}

/** A confident two-tier header: logo and search on top, a solid dark menu bar beneath it. Built for big catalogues. */
export function Bold({ props }: BlockProps<HeaderProps>) {
    const [open, setOpen] = useState(false);

    return (
        <header className="sticky top-0 z-30 text-sf-ink shadow-sm">
            <div className="bg-sf-surface">
                <Container className="flex h-16 items-center gap-3 lg:h-20 lg:gap-8">
                    <MenuButton onClick={() => setOpen(true)} className="-ml-2 lg:hidden" />
                    <Logo props={props} className="max-lg:mr-auto" />
                    {props.showSearch !== false && <SearchForm placeholder={props.searchPlaceholder} className="mx-auto hidden w-full max-w-2xl lg:block [&_input]:h-12 [&_input]:rounded-sf [&_input]:border-sf-ink/20 [&_input]:bg-sf-surface" />}
                    <div className="ml-auto flex shrink-0 items-center">
                        <LocaleSwitcher className="max-lg:hidden" />
                        <WishlistButton />
                        <AccountButton />
                        <CartButton />
                    </div>
                </Container>
            </div>
            {props.links.length > 0 && (
                <nav aria-label="Main" data-bg="dark" className="hidden bg-sf-dark text-sf-dark-ink lg:block">
                    <Container>
                        <DesktopNav links={props.links} className="-ml-3.5 [&>li>a]:rounded-none [&>li>a]:py-3.5 [&>li>a:hover]:bg-white/10" />
                    </Container>
                </nav>
            )}
            <MenuDrawer props={props} open={open} onClose={() => setOpen(false)} />
        </header>
    );
}
