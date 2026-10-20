import { usePage } from '@inertiajs/react';
import { ExternalLink, Search } from 'lucide-react';
import { useEffect, useState } from 'react';

import { CommandMenu } from '@/components/admin/command-menu';
import { Hint } from '@/components/admin/hint';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

/** The slim bar above every page: where you are, a jump-to menu, and a way to see your store. */
export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { store } = usePage().props;
    const [open, setOpen] = useState(false);

    useEffect(() => {
        const key = (e: KeyboardEvent) => {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                setOpen((o) => !o);
            }
        };
        window.addEventListener('keydown', key);

        return () => window.removeEventListener('keydown', key);
    }, []);

    return (
        <header className="sticky top-0 z-20 flex h-14 shrink-0 items-center gap-3 border-b bg-background/85 px-4 backdrop-blur-md">
            <SidebarTrigger className="-ml-1" />
            <div className="min-w-0 flex-1">
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>

            <button
                type="button"
                onClick={() => setOpen(true)}
                className="hidden h-8 w-64 cursor-pointer items-center gap-2 rounded-lg bg-card px-3 text-sm text-muted-foreground shadow-card transition-colors outline-none hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 md:flex"
            >
                <Search className="size-3.5" aria-hidden="true" />
                <span className="flex-1 text-left">Search or jump to...</span>
                <kbd className="rounded border px-1.5 text-[10px] font-semibold">Ctrl K</kbd>
            </button>
            <Hint label="Search or jump to" shortcut="Ctrl K">
                <Button variant="ghost" size="icon-sm" className="md:hidden" onClick={() => setOpen(true)} aria-label="Search or jump to">
                    <Search />
                </Button>
            </Hint>

            {store && (
                <Hint label="View your store">
                    <Button asChild variant="ghost" size="icon-sm">
                        <a href={`https://${store.domain}`} target="_blank" rel="noreferrer" aria-label="View your store in a new tab">
                            <ExternalLink />
                        </a>
                    </Button>
                </Hint>
            )}

            <CommandMenu open={open} onOpenChange={setOpen} />
        </header>
    );
}
