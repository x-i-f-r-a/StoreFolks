import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

export function EmptyState({
    icon: Icon,
    title,
    description,
    action,
    compact = false,
}: {
    icon: LucideIcon;
    title: string;
    description?: string;
    action?: ReactNode;
    compact?: boolean;
}) {
    return (
        <div className={cn('flex flex-col items-center px-6 text-center', compact ? 'py-8' : 'py-14')}>
            <span className="flex size-12 items-center justify-center rounded-xl bg-muted text-foreground shadow-hairline">
                <Icon className="size-5" />
            </span>
            <h3 className="mt-4 font-display text-lg font-semibold">{title}</h3>
            {description && (
                <p className="mt-1 max-w-sm text-sm text-muted-foreground">{description}</p>
            )}
            {action && <div className="mt-5">{action}</div>}
        </div>
    );
}
