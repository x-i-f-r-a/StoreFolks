import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

export function Container({
    className,
    children,
}: {
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={cn('mx-auto w-full max-w-6xl px-4 sm:px-6', className)}>
            {children}
        </div>
    );
}

export function SectionHeading({
    eyebrow,
    title,
    description,
    align = 'center',
    inverted = false,
}: {
    eyebrow: string;
    title: ReactNode;
    description?: ReactNode;
    align?: 'center' | 'left';
    inverted?: boolean;
}) {
    return (
        <div
            className={cn(
                'max-w-2xl',
                align === 'center' && 'mx-auto text-center',
            )}
        >
            <span className="inline-block rounded-full bg-brand-soft px-3 py-1 text-xs font-bold tracking-wider text-brand uppercase">
                {eyebrow}
            </span>
            <h2
                className={cn(
                    'mt-4 text-3xl font-extrabold tracking-tight text-balance sm:text-4xl',
                    inverted && 'text-ink-foreground',
                )}
            >
                {title}
            </h2>
            {description && (
                <p
                    className={cn(
                        'mt-4 text-base text-pretty sm:text-lg',
                        inverted
                            ? 'text-ink-foreground/70'
                            : 'text-muted-foreground',
                    )}
                >
                    {description}
                </p>
            )}
        </div>
    );
}
