import { Link } from '@inertiajs/react';

import { cn } from '@/lib/utils';

export type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    total: number;
    from: number | null;
    to: number | null;
    last_page: number;
};

export function Pagination({ page }: { page: Paginated<unknown> }) {
    if (page.last_page <= 1) {
        return page.total > 0 ? (
            <p className="px-1 text-xs text-muted-foreground">
                {page.total} {page.total === 1 ? 'result' : 'results'}
            </p>
        ) : null;
    }

    return (
        <div className="flex flex-col items-center justify-between gap-3 sm:flex-row">
            <p className="text-xs text-muted-foreground">
                Showing {page.from}-{page.to} of {page.total}
            </p>
            <nav
                className="flex flex-wrap justify-center gap-1"
                aria-label="Pagination"
            >
                {page.links.map((l, i) => {
                    const label = l.label
                        .replace('&laquo; Previous', 'Prev')
                        .replace('Next &raquo;', 'Next');

                    return l.url ? (
                        <Link
                            key={i}
                            href={l.url}
                            preserveScroll
                            className={cn(
                                'min-w-9 rounded-md border px-3 py-1.5 text-center text-sm',
                                l.active
                                    ? 'border-brand bg-brand text-brand-foreground'
                                    : 'hover:bg-accent',
                            )}
                        >
                            {label}
                        </Link>
                    ) : (
                        <span
                            key={i}
                            className="min-w-9 rounded-md border px-3 py-1.5 text-center text-sm text-muted-foreground opacity-50"
                        >
                            {label}
                        </span>
                    );
                })}
            </nav>
        </div>
    );
}
