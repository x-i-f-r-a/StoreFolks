import { router } from '@inertiajs/react';
import { Check, Globe } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

import { getLocale, t } from '../locale';
import { cx } from './ui';

function choose(patch: { language?: string; currency?: string }) {
    router.post('/locale', patch, { preserveScroll: true, preserveState: false });
}

function Options({ onDone }: { onDone?: () => void }) {
    const locale = getLocale();

    if (!locale) {
        return null;
    }

    const Row = ({ active, label, onPick }: { active: boolean; label: string; onPick: () => void }) => (
        <button
            type="button"
            role="option"
            aria-selected={active}
            onClick={() => {
                onPick();
                onDone?.();
            }}
            className={cx('flex w-full items-center justify-between gap-3 rounded-sf px-3 py-2 text-left text-sm hover:bg-sf-subtle', active && 'font-semibold')}
        >
            {label}
            {active && <Check className="size-4 text-sf-brand-text" aria-hidden="true" />}
        </button>
    );

    return (
        <div className="space-y-3">
            {locale.languages.length > 1 && (
                <div role="listbox" aria-label={t('Language')}>
                    <p className="px-3 pb-1 text-[11px] font-semibold tracking-wider text-sf-muted uppercase">{t('Language')}</p>
                    {locale.languages.map((l) => (
                        <Row key={l.code} active={l.code === locale.language} label={l.name} onPick={() => choose({ language: l.code })} />
                    ))}
                </div>
            )}
            {locale.currencies.length > 1 && (
                <div role="listbox" aria-label={t('Currency')}>
                    <p className="px-3 pb-1 text-[11px] font-semibold tracking-wider text-sf-muted uppercase">{t('Currency')}</p>
                    {locale.currencies.map((c) => (
                        <Row key={c.code} active={c.code === locale.currency.code} label={`${c.symbol} ${c.code}`} onPick={() => choose({ currency: c.code })} />
                    ))}
                </div>
            )}
        </div>
    );
}

/** Whether the store offers any choice of language or currency at all. */
export const hasLocaleChoice = () => {
    const l = getLocale();

    return !!l && (l.languages.length > 1 || l.currencies.length > 1);
};

/** The picker in the header: the current language and currency, opening a small menu. Nothing shows when there is no choice. */
export function LocaleSwitcher({ className }: { className?: string }) {
    const [open, setOpen] = useState(false);
    const box = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (!open) {
            return;
        }

        const away = (e: MouseEvent) => !box.current?.contains(e.target as Node) && setOpen(false);
        const key = (e: KeyboardEvent) => e.key === 'Escape' && setOpen(false);
        document.addEventListener('mousedown', away);
        document.addEventListener('keydown', key);

        return () => {
            document.removeEventListener('mousedown', away);
            document.removeEventListener('keydown', key);
        };
    }, [open]);

    const locale = getLocale();

    if (!locale || !hasLocaleChoice()) {
        return null;
    }

    return (
        <div ref={box} className={cx('relative', className)}>
            <button type="button" aria-haspopup="listbox" aria-expanded={open} onClick={() => setOpen(!open)} className="inline-flex h-11 items-center gap-1.5 rounded-full px-3 text-sm font-medium hover:bg-sf-subtle">
                <Globe className="size-[18px]" aria-hidden="true" />
                <span>
                    {locale.languages.length > 1 ? locale.language.toUpperCase() : ''}
                    {locale.languages.length > 1 && locale.currencies.length > 1 ? ' · ' : ''}
                    {locale.currencies.length > 1 ? locale.currency.symbol : ''}
                </span>
                <span className="sr-only">{t('Language and currency')}</span>
            </button>
            {open && (
                <div className="absolute right-0 z-50 mt-1 w-52 rounded-sf border border-current/10 bg-sf-surface p-2 text-sf-ink shadow-xl">
                    <Options onDone={() => setOpen(false)} />
                </div>
            )}
        </div>
    );
}

/** The same choices laid out inside the phone menu. */
export function LocaleList() {
    return hasLocaleChoice() ? (
        <div className="border-t border-current/10 px-2 py-3">
            <Options />
        </div>
    ) : null;
}
