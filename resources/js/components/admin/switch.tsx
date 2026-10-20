import { cn } from '@/lib/utils';

/** An on/off setting that applies as soon as you flip it. For choices that need Save, use a checkbox. */
export function Switch({
    checked,
    onCheckedChange,
    label,
    description,
    disabled,
    id,
}: {
    checked: boolean;
    onCheckedChange: (checked: boolean) => void;
    label: string;
    description?: string;
    disabled?: boolean;
    id?: string;
}) {
    return (
        <div className="flex items-start justify-between gap-4">
            <div className="min-w-0">
                <label htmlFor={id} className="text-sm font-medium">
                    {label}
                </label>
                {description && (
                    <p className="mt-0.5 text-sm text-muted-foreground">{description}</p>
                )}
            </div>
            <button
                id={id}
                type="button"
                role="switch"
                aria-checked={checked}
                disabled={disabled}
                onClick={() => onCheckedChange(!checked)}
                className={cn(
                    'relative mt-0.5 inline-flex h-6 w-10 shrink-0 cursor-pointer items-center rounded-full border border-transparent transition-colors duration-150 outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50',
                    checked ? 'bg-brand' : 'bg-input',
                )}
            >
                <span
                    aria-hidden="true"
                    className={cn(
                        'size-4.5 rounded-full bg-white shadow-sm transition-transform duration-150 ease-[var(--ease-standard)]',
                        checked ? 'translate-x-[1.1rem]' : 'translate-x-0.5',
                    )}
                />
            </button>
        </div>
    );
}
