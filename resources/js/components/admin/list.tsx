import { Link } from '@inertiajs/react';
import type { CSSProperties, ReactNode } from 'react';

import { cn } from '@/lib/utils';

/**
 * Building blocks for list screens (products, orders, customers...).
 *
 * A list is a card with an optional toolbar, a column header that only shows on
 * wide screens, and rows that become stacked cards on phones. Pages supply the
 * columns as a CSS grid template, so the same pieces fit any data.
 *
 *   <ListCard>
 *     <ListToolbar>...tabs, search...</ListToolbar>
 *     <ListHead columns="2rem 1fr 8rem 8rem" labels={['', 'Product', 'Status', 'Price']} />
 *     <ListRow columns="2rem 1fr 8rem 8rem" href={...}>...cells</ListRow>
 *   </ListCard>
 */

export function ListCard({
    children,
    className,
}: {
    children: ReactNode;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'overflow-hidden rounded-xl bg-card shadow-card',
                className,
            )}
        >
            {children}
        </div>
    );
}

export function ListToolbar({
    children,
    className,
}: {
    children: ReactNode;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'flex flex-col gap-3 border-b px-4 py-3 sm:flex-row sm:flex-wrap sm:items-center',
                className,
            )}
        >
            {children}
        </div>
    );
}

export function ListHead({
    columns,
    labels,
    aligns = [],
}: {
    columns: string;
    labels: ReactNode[];
    /** 'right' for money and quantities, so figures line up. */
    aligns?: ('left' | 'right')[];
}) {
    return (
        <div
            style={{ '--cols': columns } as CSSProperties}
            className="hidden items-center gap-3 border-b bg-muted/50 px-4 py-2 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase md:grid md:grid-cols-[var(--cols)]"
        >
            {labels.map((label, i) => (
                <span key={i} className={aligns[i] === 'right' ? 'text-right' : undefined}>
                    {label}
                </span>
            ))}
        </div>
    );
}

export function ListRow({
    columns,
    href,
    selected,
    children,
    className,
}: {
    columns: string;
    href?: string;
    selected?: boolean;
    children: ReactNode;
    className?: string;
}) {
    const classes = cn(
        'group/row flex flex-wrap items-center gap-x-3 gap-y-1 border-b px-4 py-3 transition-colors duration-150 last:border-b-0 md:grid md:grid-cols-[var(--cols)]',
        href && 'hover:bg-accent/60',
        selected && 'bg-brand-soft/50',
        className,
    );
    const style = { '--cols': columns } as CSSProperties;

    return href ? (
        <Link href={href} style={style} className={classes}>
            {children}
        </Link>
    ) : (
        <div style={style} className={classes}>
            {children}
        </div>
    );
}

/** A small thumbnail with a graceful placeholder, used in product, order and customer rows. */
export function Thumb({
    src,
    alt = '',
    className,
    fallback,
}: {
    src?: string | null;
    alt?: string;
    className?: string;
    fallback?: ReactNode;
}) {
    return (
        <span
            className={cn(
                'flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-muted text-muted-foreground shadow-hairline',
                className,
            )}
        >
            {src ? (
                <img src={src} alt={alt} loading="lazy" className="size-full object-cover" />
            ) : (
                fallback
            )}
        </span>
    );
}
