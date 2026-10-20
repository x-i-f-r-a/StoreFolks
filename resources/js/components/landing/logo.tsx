import { usePage } from '@inertiajs/react';

import AppLogoIcon from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';

export default function Logo({
    className,
    inverted = false,
}: {
    className?: string;
    inverted?: boolean;
}) {
    const { name } = usePage().props;

    return (
        <span className={cn('inline-flex items-center gap-2', className)}>
            <span className="flex size-9 items-center justify-center rounded-xl bg-brand text-brand-foreground shadow-sm">
                <AppLogoIcon className="size-6 fill-current" />
            </span>
            <span
                className={cn(
                    'text-lg font-extrabold tracking-tight',
                    inverted ? 'text-ink-foreground' : 'text-foreground',
                )}
            >
                {name}
            </span>
        </span>
    );
}
