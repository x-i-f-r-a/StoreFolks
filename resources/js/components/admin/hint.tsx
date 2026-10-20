import type { ReactNode } from 'react';

import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';

/**
 * A short label for an icon-only control, shown on hover and keyboard focus.
 *
 * Radix positions it against the viewport edges and renders it in a portal,
 * so it is never clipped by a scrolling table or card. Use it for controls
 * that have no visible text; never put information in a hint that a user
 * needs in order to finish a task.
 */
export function Hint({
    label,
    shortcut,
    side = 'top',
    children,
}: {
    label: ReactNode;
    shortcut?: string;
    side?: 'top' | 'right' | 'bottom' | 'left';
    children: ReactNode;
}) {
    return (
        <TooltipProvider delayDuration={350} skipDelayDuration={250}>
            <Tooltip>
                <TooltipTrigger asChild>{children}</TooltipTrigger>
                <TooltipContent side={side} collisionPadding={12}>
                    {label}
                    {shortcut && (
                        <kbd className="ml-2 rounded bg-white/15 px-1.5 py-0.5 font-sans text-[10px] font-semibold">
                            {shortcut}
                        </kbd>
                    )}
                </TooltipContent>
            </Tooltip>
        </TooltipProvider>
    );
}
