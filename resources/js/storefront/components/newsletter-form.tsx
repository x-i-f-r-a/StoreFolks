import { useForm } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { useId, useState } from 'react';

import { cx } from './ui';
import { t } from '../locale';
import { guard, rule } from '../validation';

/** Email signup that posts to the store's own newsletter list. */
export function NewsletterForm({ placeholder = 'Your email address', button = 'Subscribe', className, inverse = false }: { placeholder?: string; button?: string; className?: string; inverse?: boolean }) {
    const form = useForm({ email: '' });
    const id = useId();
    const [done, setDone] = useState(false);

    if (done) {
        return (
            <p role="status" className={cx('flex items-center gap-2 text-sm font-medium', className)}>
                <span className="flex size-6 items-center justify-center rounded-full bg-emerald-500 text-white">
                    <Check className="size-3.5" />
                </span>
                {t('Thanks for subscribing. Watch your inbox.')}
            </p>
        );
    }

    return (
        <form
            noValidate
            className={className}
            onSubmit={(e) => {
                e.preventDefault();
                if (!guard(form, { email: [rule.required(), rule.email(), rule.max(255)] })) return;
                form.post('/newsletter', { preserveScroll: true, preserveState: true, onSuccess: () => setDone(true) });
            }}
        >
            <label htmlFor={id} className="sr-only">
                {t('Email address')}
            </label>
            <div className="flex flex-col gap-2 sm:flex-row">
                <input
                    id={id}
                    type="email"
                    name="email"
                    maxLength={255}
                    inputMode="email"
                    autoComplete="email"
                    placeholder={placeholder}
                    value={form.data.email}
                    onChange={(e) => form.setData('email', e.target.value)}
                    aria-invalid={!!form.errors.email}
                    aria-describedby={form.errors.email ? `${id}-error` : undefined}
                    className="h-12 w-full min-w-0 rounded-sf sm:flex-1 border border-current/25 bg-sf-surface px-4 text-base text-sf-ink outline-none focus:border-sf-brand focus:ring-2 focus:ring-sf-brand/30 aria-invalid:border-red-500"
                />
                <button type="submit" disabled={form.processing} className={cx('sf-btn', inverse ? 'sf-btn-inverse' : 'sf-btn-primary sf-btn-solid', 'sm:min-w-36')}>
                    {form.processing ? 'Subscribing...' : button}
                </button>
            </div>
            {form.errors.email && (
                <p id={`${id}-error`} role="alert" className="mt-2 text-sm text-red-500">
                    {form.errors.email}
                </p>
            )}
        </form>
    );
}
