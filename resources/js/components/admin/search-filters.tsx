import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

function visit(params: Record<string, string | null | undefined>) {
    const clean: Record<string, string> = {};

    Object.entries(params).forEach(([k, v]) => {
        if (v) {
            clean[k] = v;
        }
    });

    router.get(window.location.pathname, clean, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

/** Debounced search box that reloads the current page with ?q=. */
export function SearchBox({
    value,
    extra = {},
    placeholder = 'Search',
}: {
    value: string | null;
    extra?: Record<string, string | null | undefined>;
    placeholder?: string;
}) {
    const [q, setQ] = useState(value ?? '');
    const first = useRef(true);

    useEffect(() => {
        if (first.current) {
            first.current = false;

            return;
        }

        const t = setTimeout(() => visit({ ...extra, q }), 300);

        return () => clearTimeout(t);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [q]);

    return (
        <div className="relative w-full sm:max-w-xs">
            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
            <Input
                type="search"
                value={q}
                onChange={(e) => setQ(e.target.value)}
                placeholder={placeholder}
                className="pl-9"
                aria-label={placeholder}
            />
        </div>
    );
}

/** Segmented tabs that set a query param (e.g. ?status=draft). Keyboard operable, with counts. */
export function FilterTabs({
    param,
    current,
    tabs,
    extra = {},
}: {
    param: string;
    current: string | null;
    tabs: { value: string | null; label: string; count?: number }[];
    extra?: Record<string, string | null | undefined>;
}) {
    return (
        <div
            role="tablist"
            aria-label="Filter"
            className="-mx-1 flex gap-1 overflow-x-auto px-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
        >
            {tabs.map((t) => {
                const active = (t.value ?? null) === (current ?? null);

                return (
                    <button
                        key={t.label}
                        type="button"
                        role="tab"
                        aria-selected={active}
                        onClick={() => visit({ ...extra, [param]: t.value })}
                        className={cn(
                            'shrink-0 cursor-pointer rounded-md px-3 py-1.5 text-sm font-medium transition-colors duration-150 outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                            active
                                ? 'bg-foreground text-background'
                                : 'text-muted-foreground hover:bg-accent hover:text-foreground',
                        )}
                    >
                        {t.label}
                        {t.count !== undefined && (
                            <span className="ml-1.5 text-xs tabular-nums">{t.count}</span>
                        )}
                    </button>
                );
            })}
        </div>
    );
}
