import { Minus, Plus } from 'lucide-react';
import type { InputHTMLAttributes, ReactNode } from 'react';

import { cx } from './ui';
import { t } from '../locale';

export function QtyStepper({ value, max, onChange, label, disabled }: { value: number; max: number; onChange: (qty: number) => void; label: string; disabled?: boolean }) {
    const btn = 'inline-flex size-10 items-center justify-center hover:bg-sf-subtle disabled:opacity-40';

    return (
        <div role="group" aria-label={label} className="inline-flex items-center overflow-hidden rounded-sf border border-current/20">
            <button type="button" className={btn} aria-label={t('Decrease quantity')} disabled={disabled || value <= 0} onClick={() => onChange(value - 1)}>
                <Minus className="size-4" />
            </button>
            <span className="w-9 text-center text-sm font-semibold" aria-live="polite">
                {value}
            </span>
            <button type="button" className={btn} aria-label={t('Increase quantity')} disabled={disabled || value >= max} onClick={() => onChange(value + 1)}>
                <Plus className="size-4" />
            </button>
        </div>
    );
}

/** Labelled text input with an error message, sized for thumbs. */
export function TextField({ label, error, hint, className, ...input }: { label: string; error?: string; hint?: string; className?: string } & InputHTMLAttributes<HTMLInputElement>) {
    const id = input.id ?? `f-${input.name}`;

    return (
        <div className={cx('grid gap-1.5', className)}>
            <label htmlFor={id} className="text-[13px] font-semibold">
                {label}
            </label>
            <input
                id={id}
                aria-invalid={!!error}
                aria-describedby={error ? `${id}-err` : undefined}
                className="h-12 w-full rounded-sf border border-current/20 bg-sf-surface px-3.5 text-base text-sf-ink outline-none transition-shadow placeholder:text-sf-muted/70 hover:border-current/40 focus-visible:border-sf-ink focus-visible:ring-2 focus-visible:ring-sf-ink/15 aria-invalid:border-red-600"
                {...input}
            />
            {hint && !error && <p className="text-xs text-sf-muted">{hint}</p>}
            {error && (
                <p id={`${id}-err`} role="alert" className="text-sm text-red-600">
                    {error}
                </p>
            )}
        </div>
    );
}

export function ErrorBanner({ children }: { children?: ReactNode }) {
    return children ? (
        <p role="alert" className="rounded-sf border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {children}
        </p>
    ) : null;
}

export function SubmitButton({ children, disabled, className }: { children: ReactNode; disabled?: boolean; className?: string }) {
    return (
        <button
            type="submit"
            disabled={disabled}
            className={cx(
                'inline-flex min-h-12 w-full items-center justify-center rounded-sf bg-sf-brand px-6 text-base font-semibold text-sf-brand-contrast transition-opacity hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sf-brand disabled:opacity-50',
                className,
            )}
        >
            {children}
        </button>
    );
}
