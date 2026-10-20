import { router } from '@inertiajs/react';
import { CornerDownLeft, Search } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';

import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
import { createActions, navGroups, settingsNav } from '@/lib/navigation';
import { toUrl } from '@/lib/utils';
import { cn } from '@/lib/utils';

type Entry = { title: string; group: string; href: string; icon?: React.ComponentType<{ className?: string }> | null };

/**
 * Jump to any page or start creating something from the keyboard (Ctrl or Cmd + K).
 * Built on the same navigation model as the sidebar, so it never drifts out of date.
 */
export function CommandMenu({ open, onOpenChange }: { open: boolean; onOpenChange: (open: boolean) => void }) {
    const [query, setQuery] = useState('');
    const [active, setActive] = useState(0);
    const list = useRef<HTMLUListElement>(null);

    const entries = useMemo<Entry[]>(
        () => [
            ...createActions.map((a) => ({ title: a.title, group: 'Create', href: toUrl(a.href), icon: a.icon })),
            ...navGroups.flatMap((g) => g.items.filter((i) => !i.soon).map((i) => ({ title: i.title, group: 'Go to', href: toUrl(i.href), icon: i.icon }))),
            { title: settingsNav.title, group: 'Go to', href: toUrl(settingsNav.href), icon: settingsNav.icon },
        ],
        [],
    );

    const shown = useMemo(() => {
        const q = query.trim().toLowerCase();

        return q ? entries.filter((e) => e.title.toLowerCase().includes(q) || e.group.toLowerCase().includes(q)) : entries;
    }, [entries, query]);

    useEffect(() => {
        if (open) {
            setQuery('');
            setActive(0);
        }
    }, [open]);

    useEffect(() => setActive(0), [query]);

    useEffect(() => {
        list.current?.querySelector('[aria-selected="true"]')?.scrollIntoView({ block: 'nearest' });
    }, [active]);

    const go = (entry?: Entry) => {
        if (!entry) {
            return;
        }

        onOpenChange(false);
        router.visit(entry.href);
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="top-[20%] translate-y-0 gap-0 overflow-hidden p-0 sm:max-w-lg" showCloseButton={false}>
                <DialogTitle className="sr-only">Search and jump</DialogTitle>
                <DialogDescription className="sr-only">Type to find a page or an action, then press Enter.</DialogDescription>
                <div className="flex items-center gap-3 border-b px-4">
                    <Search className="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                    <input
                        autoFocus
                        role="combobox"
                        aria-expanded="true"
                        aria-controls="command-list"
                        aria-activedescendant={shown[active] ? `cmd-${active}` : undefined}
                        value={query}
                        onChange={(e) => setQuery(e.target.value)}
                        onKeyDown={(e) => {
                            if (e.key === 'ArrowDown') {
                                e.preventDefault();
                                setActive((i) => Math.min(i + 1, shown.length - 1));
                            } else if (e.key === 'ArrowUp') {
                                e.preventDefault();
                                setActive((i) => Math.max(i - 1, 0));
                            } else if (e.key === 'Enter') {
                                e.preventDefault();
                                go(shown[active]);
                            }
                        }}
                        placeholder="Search pages and actions"
                        className="h-12 flex-1 bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                    />
                    <kbd className="rounded border px-1.5 py-0.5 text-[10px] font-semibold text-muted-foreground">Esc</kbd>
                </div>
                <ul id="command-list" ref={list} role="listbox" className="max-h-72 overflow-y-auto p-2">
                    {shown.length === 0 && <li className="px-3 py-8 text-center text-sm text-muted-foreground">Nothing matches "{query}"</li>}
                    {shown.map((e, i) => {
                        const header = i === 0 || shown[i - 1].group !== e.group;

                        return (
                            <li key={`${e.group}-${e.title}`} role="presentation">
                                {header && <p className="px-3 pt-2 pb-1 text-[10px] font-semibold tracking-[0.14em] text-muted-foreground uppercase">{e.group}</p>}
                                <button
                                    id={`cmd-${i}`}
                                    type="button"
                                    role="option"
                                    aria-selected={i === active}
                                    onMouseMove={() => setActive(i)}
                                    onClick={() => go(e)}
                                    className={cn('flex w-full cursor-pointer items-center gap-3 rounded-md px-3 py-2 text-left text-sm', i === active && 'bg-accent')}
                                >
                                    {e.icon && <e.icon className="size-4 text-muted-foreground" />}
                                    <span className="flex-1">{e.title}</span>
                                    {i === active && <CornerDownLeft className="size-3.5 text-muted-foreground" aria-hidden="true" />}
                                </button>
                            </li>
                        );
                    })}
                </ul>
            </DialogContent>
        </Dialog>
    );
}
