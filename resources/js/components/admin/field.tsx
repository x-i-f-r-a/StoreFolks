import type { ReactNode } from 'react';

import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';

export function Field({
    label,
    htmlFor,
    error,
    hint,
    required,
    children,
    className = '',
}: {
    label?: ReactNode;
    htmlFor?: string;
    error?: string;
    hint?: ReactNode;
    /** Adds a visible asterisk and tells screen readers the field is required. */
    required?: boolean;
    children: ReactNode;
    className?: string;
}) {
    return (
        <div className={`grid gap-1.5 ${className}`}>
            {label && (
                <Label htmlFor={htmlFor}>
                    {label}
                    {required && (
                        <span className="text-destructive" aria-hidden="true">
                            *
                        </span>
                    )}
                </Label>
            )}
            {children}
            {hint && !error && (
                <p className="text-xs text-muted-foreground">{hint}</p>
            )}
            <InputError message={error} />
        </div>
    );
}

export const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-base outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm';
