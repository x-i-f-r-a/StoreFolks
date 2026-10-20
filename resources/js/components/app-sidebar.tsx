import { Link, usePage } from '@inertiajs/react';
import { Fragment, useCallback, useEffect, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { ChevronDown, ChevronRight, ExternalLink, PackageCheck, Plus, Puzzle, ShieldCheck } from 'lucide-react';

import { Hint } from '@/components/admin/hint';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Sidebar, SidebarContent, SidebarFooter, SidebarGroup, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem, SidebarMenuSub, SidebarMenuSubButton, SidebarMenuSubItem } from '@/components/ui/sidebar';
import { createActions, navGroups, settingsNav } from '@/lib/navigation';
import { dashboard } from '@/routes';

/**
 * The menu scrolls when it is taller than the window. This shows it: a line and a soft fade appear on whichever side
 * has more menu beyond it, and the scrollbar stays visible, so nobody has to guess that Reviews or Design continue below.
 */
function ScrollCues({ children }: { children: ReactNode }) {
    const ref = useRef<HTMLDivElement>(null);
    const [edge, setEdge] = useState({ top: false, bottom: false });

    const measure = useCallback(() => {
        const el = ref.current;

        if (el) {
            setEdge({ top: el.scrollTop > 2, bottom: el.scrollTop + el.clientHeight < el.scrollHeight - 2 });
        }
    }, []);

    useEffect(() => {
        const el = ref.current;

        if (!el) return;

        measure();
        const observer = new ResizeObserver(measure);
        observer.observe(el);
        Array.from(el.children).forEach((c) => observer.observe(c));

        return () => observer.disconnect();
    }, [measure, children]);

    const line = 'pointer-events-none absolute inset-x-0 z-10 h-px bg-sidebar-border transition-opacity duration-150 group-data-[collapsible=icon]:hidden';
    const fade = 'pointer-events-none absolute inset-x-0 z-10 h-8 from-sidebar to-transparent transition-opacity duration-150 group-data-[collapsible=icon]:hidden';

    return (
        <div className="relative flex min-h-0 flex-1 flex-col">
            <div aria-hidden="true" className={`${line} top-0 ${edge.top ? 'opacity-100' : 'opacity-0'}`} />
            <div aria-hidden="true" className={`${fade} top-px bg-gradient-to-b ${edge.top ? 'opacity-100' : 'opacity-0'}`} />
            <SidebarContent ref={ref} onScroll={measure} className="gap-1 px-1 [scrollbar-color:var(--sidebar-border)_transparent] [scrollbar-width:thin]">
                {children}
            </SidebarContent>
            <div aria-hidden="true" className={`${fade} bottom-px bg-gradient-to-t ${edge.bottom ? 'opacity-100' : 'opacity-0'}`} />
            <div aria-hidden="true" className={`${line} bottom-0 ${edge.bottom ? 'opacity-100' : 'opacity-0'}`} />
        </div>
    );
}

type InstalledApp = { id: string; name: string; href: string; items: { title: string; href: string }[] };

const remembered = (key: string, fallback: boolean) => {
    try {
        const v = localStorage.getItem(key);

        return v === null ? fallback : v === 'open';
    } catch {
        return fallback;
    }
};

const remember = (key: string, open: boolean) => {
    try {
        localStorage.setItem(key, open ? 'open' : 'closed');
    } catch {
        /* the choice just is not remembered */
    }
};

/** One installed app. With several links (its pages and its settings) it opens like a folder; with one it is a plain link. */
function AppNode({ app }: { app: InstalledApp }) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const url = usePage().url;
    const path = (href: string) => href.split('?')[0];
    const here = (href: string) => (href.includes('?') ? url.includes(href.split('?')[1]) && isCurrentOrParentUrl(path(href)) : isCurrentOrParentUrl(path(href)) && !url.includes('settings='));
    const active = app.items.some((i) => here(i.href));
    const [open, setOpen] = useState(() => remembered(`sf-app-${app.id}`, false));

    if (app.items.length <= 1) {
        return (
            <SidebarMenuItem>
                <SidebarMenuButton asChild isActive={active} size="sm">
                    <Link href={app.href} prefetch>
                        <Puzzle />
                        <span>{app.name}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        );
    }

    const expanded = open || active;

    return (
        <SidebarMenuItem>
            <Collapsible
                open={expanded}
                onOpenChange={(o) => {
                    setOpen(o);
                    remember(`sf-app-${app.id}`, o);
                }}
            >
                <CollapsibleTrigger asChild>
                    <SidebarMenuButton size="sm" isActive={active && !expanded}>
                        <Puzzle />
                        <span>{app.name}</span>
                        <ChevronRight className={`ml-auto size-3 transition-transform ${expanded ? 'rotate-90' : ''}`} aria-hidden="true" />
                    </SidebarMenuButton>
                </CollapsibleTrigger>
                <CollapsibleContent>
                    <SidebarMenuSub className="mx-3.5 mt-0.5 gap-0.5 border-l border-sidebar-border px-2 py-0">
                        {app.items.map((i) => (
                            <SidebarMenuSubItem key={i.href}>
                                <SidebarMenuSubButton asChild isActive={here(i.href)} size="sm">
                                    <Link href={i.href} prefetch>
                                        <span>{i.title}</span>
                                    </Link>
                                </SidebarMenuSubButton>
                            </SidebarMenuSubItem>
                        ))}
                    </SidebarMenuSub>
                </CollapsibleContent>
            </Collapsible>
        </SidebarMenuItem>
    );
}

/** The apps this store has on, listed under the Apps entry like Shopify's: each app opens to its own pages and settings. */
function InstalledApps({ apps }: { apps: InstalledApp[] }) {
    const [open, setOpen] = useState(() => remembered('sf-sidebar-apps', true));

    if (apps.length === 0) {
        return null;
    }

    return (
        <SidebarGroup className="-mt-1 px-2 py-0 pb-1.5 group-data-[collapsible=icon]:hidden">
            <Collapsible
                open={open}
                onOpenChange={(o) => {
                    setOpen(o);
                    remember('sf-sidebar-apps', o);
                }}
            >
                <CollapsibleTrigger className="ml-3 flex h-7 w-[calc(100%-0.75rem)] cursor-pointer items-center gap-1 rounded-md px-2 text-xs font-medium text-sidebar-muted outline-none hover:text-sidebar-foreground focus-visible:ring-2 focus-visible:ring-sidebar-ring">
                    <ChevronRight className={`size-3 transition-transform ${open ? 'rotate-90' : ''}`} aria-hidden="true" />
                    Installed
                    <span className="ml-auto rounded-full bg-sidebar-accent px-1.5 py-0.5 text-[10px] tabular-nums">{apps.length}</span>
                </CollapsibleTrigger>
                <CollapsibleContent>
                    <SidebarMenu className="mt-0.5 ml-5 gap-0.5 border-l border-sidebar-border pl-1.5">
                        {apps.map((a) => (
                            <AppNode key={a.id} app={a} />
                        ))}
                    </SidebarMenu>
                </CollapsibleContent>
            </Collapsible>
        </SidebarGroup>
    );
}

export function AppSidebar() {
    const { store, installedApps, isPlatformAdmin } = usePage<{ installedApps?: InstalledApp[]; isPlatformAdmin?: boolean }>().props;

    return (
        <Sidebar collapsible="icon" variant="sidebar">
            <SidebarHeader className="gap-3 p-3">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>

                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <button
                            type="button"
                            className="group flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-sidebar-primary px-3 py-2 text-sm font-semibold text-sidebar-primary-foreground transition-[filter,transform] duration-150 outline-none hover:brightness-110 focus-visible:ring-[3px] focus-visible:ring-sidebar-ring active:translate-y-px group-data-[collapsible=icon]:size-8 group-data-[collapsible=icon]:px-0"
                        >
                            <Plus className="size-4 shrink-0" />
                            <span className="group-data-[collapsible=icon]:hidden">Create</span>
                            <ChevronDown className="ml-auto size-3.5 opacity-70 group-data-[collapsible=icon]:hidden" />
                        </button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="start" className="w-56">
                        <DropdownMenuLabel className="text-xs text-muted-foreground">Create new</DropdownMenuLabel>
                        {createActions.map((a) => (
                            <DropdownMenuItem key={a.title} asChild>
                                <Link href={a.href}>
                                    {a.icon && <a.icon />} {a.title}
                                </Link>
                            </DropdownMenuItem>
                        ))}
                    </DropdownMenuContent>
                </DropdownMenu>
            </SidebarHeader>

            <ScrollCues>
                {navGroups.map((group, i) => (
                    <Fragment key={group.label ?? i}>
                        <NavMain items={group.items} label={group.label} />
                        {/* The apps a store has on sit right under Apps, where they are managed. */}
                        {group.label === 'Storefront' && <InstalledApps apps={installedApps ?? []} />}
                    </Fragment>
                ))}
                {isPlatformAdmin && (
                    <NavMain
                        label="Platform"
                        items={[
                            { title: 'Control room', href: '/platform', icon: ShieldCheck },
                            { title: 'Developer review', href: '/platform/packages', icon: PackageCheck },
                        ]}
                    />
                )}
            </ScrollCues>

            <SidebarFooter className="gap-1 border-t border-sidebar-border p-3">
                {store && (
                    <Hint label="Open your store in a new tab" side="right">
                        <a
                            href={`https://${store.domain}`}
                            target="_blank"
                            rel="noreferrer"
                            className="group flex items-center gap-2 rounded-lg px-2 py-1.5 text-xs text-sidebar-muted transition-colors outline-none hover:bg-sidebar-accent hover:text-sidebar-accent-foreground focus-visible:ring-[3px] focus-visible:ring-sidebar-ring group-data-[collapsible=icon]:hidden"
                        >
                            <span className="min-w-0 flex-1">
                                <span className="block truncate text-sm font-semibold text-sidebar-foreground">{store.name}</span>
                                <span className="block truncate">{store.domain}</span>
                            </span>
                            <ExternalLink className="size-3.5 shrink-0 opacity-60 group-hover:opacity-100" />
                        </a>
                    </Hint>
                )}
                <NavFooter items={[settingsNav]} className="p-0" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
