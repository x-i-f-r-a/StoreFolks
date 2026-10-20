import { cn } from '@/lib/utils';

/**
 * One status vocabulary for the whole dashboard. Tone comes from the semantic
 * status tokens, and a dot plus the word always travel together so colour is
 * never the only signal.
 */
const tones = {
    success: 'bg-success-soft text-success',
    warning: 'bg-warning-soft text-warning',
    danger: 'bg-destructive-soft text-destructive',
    info: 'bg-info-soft text-info',
    neutral: 'bg-muted text-muted-foreground',
} as const;

export type StatusTone = keyof typeof tones;

const map: Record<string, [string, StatusTone]> = {
    // product
    active: ['Active', 'success'],
    draft: ['Draft', 'neutral'],
    archived: ['Archived', 'neutral'],
    inactive: ['Inactive', 'neutral'],
    // domain
    connected: ['Connected', 'success'],
    not_connected: ['Not connected yet', 'warning'],
    // order
    open: ['Open', 'info'],
    closed: ['Closed', 'neutral'],
    cancelled: ['Cancelled', 'danger'],
    // payment
    pending: ['Payment pending', 'warning'],
    paid: ['Paid', 'success'],
    partially_refunded: ['Partly refunded', 'warning'],
    refunded: ['Refunded', 'neutral'],
    // fulfillment
    unfulfilled: ['Unfulfilled', 'warning'],
    partial: ['Partly fulfilled', 'info'],
    fulfilled: ['Fulfilled', 'success'],
};

export function StatusBadge({
    value,
    label,
    tone,
}: {
    value: string;
    label?: string;
    tone?: StatusTone;
}) {
    const [text, defaultTone] = map[value] ?? [value, 'neutral'];

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full py-0.5 pr-2.5 pl-2 text-xs font-semibold whitespace-nowrap',
                tones[tone ?? defaultTone],
            )}
        >
            <span aria-hidden="true" className="size-1.5 rounded-full bg-current" />
            {label ?? text}
        </span>
    );
}
