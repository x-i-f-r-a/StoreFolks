import { Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

export function PageContainer({
    children,
    narrow = false,
    className,
}: {
    children: ReactNode;
    narrow?: boolean;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'mx-auto flex w-full flex-col gap-6 p-4 sm:p-6 lg:p-8',
                narrow ? 'max-w-3xl' : 'max-w-6xl',
                className,
            )}
        >
            {children}
        </div>
    );
}

/**
 * The top of every page: where you are, what this is, and the main thing you can do.
 * The title is set in the display serif so each screen has a clear anchor.
 */
export function PageHeader({
    title,
    description,
    actions,
    backHref,
    backLabel = 'Back',
    eyebrow,
}: {
    title: ReactNode;
    description?: ReactNode;
    actions?: ReactNode;
    backHref?: string;
    backLabel?: string;
    eyebrow?: ReactNode;
}) {
    return (
        <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div className="min-w-0">
                {backHref && (
                    <Link
                        href={backHref}
                        className="mb-2 inline-flex items-center gap-1 text-sm text-muted-foreground transition-colors hover:text-foreground"
                    >
                        <ArrowLeft className="size-3.5" /> {backLabel}
                    </Link>
                )}
                {eyebrow && (
                    <p className="mb-1 text-xs font-semibold tracking-[0.14em] text-brand uppercase">
                        {eyebrow}
                    </p>
                )}
                <h1 className="truncate font-display text-[1.375rem] leading-tight font-semibold tracking-tight sm:text-3xl">
                    {title}
                </h1>
                {description && (
                    <p className="mt-1 max-w-2xl text-sm text-muted-foreground">{description}</p>
                )}
            </div>
            {actions && (
                <div className="flex shrink-0 flex-wrap items-center gap-2">{actions}</div>
            )}
        </header>
    );
}

/**
 * A group of related content or settings. With `split`, the title and help sit
 * on the left and the fields on the right, which keeps long settings pages scannable.
 */
export function Section({
    title,
    description,
    children,
    className = '',
    split = false,
    actions,
}: {
    title?: ReactNode;
    description?: ReactNode;
    children: ReactNode;
    className?: string;
    split?: boolean;
    actions?: ReactNode;
}) {
    const heading = title && (
        <div className={cn('flex items-start justify-between gap-3', !split && 'mb-4')}>
            <div>
                <h2 className="font-semibold">{title}</h2>
                {description && (
                    <p className="mt-0.5 text-sm text-muted-foreground">{description}</p>
                )}
            </div>
            {actions}
        </div>
    );

    return (
        <section
            className={cn(
                'rounded-xl bg-card p-4 shadow-card sm:p-5',
                split && 'grid gap-5 md:grid-cols-[14rem_1fr] md:gap-8',
                className,
            )}
        >
            {heading}
            <div className="min-w-0">{children}</div>
        </section>
    );
}
