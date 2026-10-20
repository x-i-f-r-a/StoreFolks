import * as TooltipPrimitive from '@radix-ui/react-tooltip';
import { X } from 'lucide-react';
import type { ButtonHTMLAttributes, ReactNode } from 'react';
import { useEffect, useRef } from 'react';

export const cx = (...parts: (string | false | null | undefined)[]) => parts.filter(Boolean).join(' ');

export const inputClass =
    'h-9 w-full rounded-md border border-ed-line-strong bg-ed-card px-2.5 text-sm text-ed-ink outline-none focus:border-ed-brand focus:ring-2 focus:ring-ed-ring/30';

export function Btn({
    variant = 'ghost',
    className,
    ...props
}: ButtonHTMLAttributes<HTMLButtonElement> & { variant?: 'primary' | 'ghost' | 'outline' }) {
    return (
        <button
            type="button"
            {...props}
            className={cx(
                'inline-flex h-9 items-center justify-center gap-1.5 rounded-md px-3 text-sm font-semibold whitespace-nowrap transition-colors duration-150 disabled:cursor-not-allowed disabled:opacity-40',
                variant === 'primary' && 'bg-ed-brand text-white hover:bg-ed-brand-hover',
                variant === 'outline' && 'border border-ed-line-strong bg-ed-card text-ed-ink hover:bg-ed-subtle',
                variant === 'ghost' && 'text-ed-ink hover:bg-ed-subtle',
                className,
            )}
        />
    );
}

/**
 * A short label for a control that has only an icon, shown on hover and keyboard focus.
 * The editor loads none of the dashboard's tokens, so this is its own small tooltip.
 */
export function Tip({ label, shortcut, children }: { label: ReactNode; shortcut?: string; children: ReactNode }) {
    return (
        <TooltipPrimitive.Provider delayDuration={350} skipDelayDuration={250}>
            <TooltipPrimitive.Root>
                <TooltipPrimitive.Trigger asChild>{children}</TooltipPrimitive.Trigger>
                <TooltipPrimitive.Portal>
                    <TooltipPrimitive.Content
                        sideOffset={6}
                        collisionPadding={12}
                        className="z-[120] max-w-xs rounded-md bg-ed-ink px-2.5 py-1.5 text-xs font-medium text-ed-ink-foreground shadow-ed-pop"
                    >
                        {label}
                        {shortcut && <kbd className="ml-2 rounded bg-white/15 px-1.5 py-0.5 font-sans text-[10px] font-semibold">{shortcut}</kbd>}
                    </TooltipPrimitive.Content>
                </TooltipPrimitive.Portal>
            </TooltipPrimitive.Root>
        </TooltipPrimitive.Provider>
    );
}

const focusable = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

/**
 * Centered dialog or right-hand drawer. Esc closes it, focus moves inside when it opens, Tab stays
 * inside while it is open, and focus returns to whatever opened it afterwards.
 */
export function Overlay({
    title,
    onClose,
    children,
    side = false,
    wide = false,
}: {
    title: string;
    onClose: () => void;
    children: ReactNode;
    side?: boolean;
    wide?: boolean;
}) {
    const panel = useRef<HTMLDivElement>(null);
    // Parents pass a fresh onClose on every render; keep the latest in a ref so the effect runs once, on open.
    const close = useRef(onClose);
    close.current = onClose;

    useEffect(() => {
        const opener = document.activeElement as HTMLElement | null;
        panel.current?.querySelector<HTMLElement>(focusable)?.focus();

        const onKey = (e: KeyboardEvent) => {
            if (e.key === 'Escape') {
                close.current();

                return;
            }

            if (e.key !== 'Tab' || !panel.current) {
                return;
            }

            const items = Array.from(panel.current.querySelectorAll<HTMLElement>(focusable)).filter((el) => el.offsetParent !== null);

            if (items.length === 0) {
                return;
            }

            const first = items[0];
            const last = items[items.length - 1];

            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        };
        window.addEventListener('keydown', onKey);

        return () => {
            window.removeEventListener('keydown', onKey);
            opener?.focus?.();
        };
    }, []);

    return (
        <div className="fixed inset-0 z-[100] flex" role="dialog" aria-modal="true" aria-label={title}>
            <button type="button" tabIndex={-1} aria-label="Close" className="absolute inset-0 bg-ed-ink/45 backdrop-blur-[1px]" onClick={onClose} />
            <div
                ref={panel}
                className={cx(
                    'relative flex max-h-full flex-col bg-ed-card text-ed-ink shadow-ed-pop',
                    side ? 'ml-auto h-full w-full max-w-sm border-l border-ed-line' : cx('m-auto w-[calc(100%-2rem)] rounded-2xl', wide ? 'max-w-3xl' : 'max-w-md'),
                )}
            >
                <div className="flex items-center justify-between border-b border-ed-line px-4 py-3">
                    <h2 className="text-base font-bold">{title}</h2>
                    <button type="button" onClick={onClose} aria-label="Close" className="rounded-md p-1.5 text-ed-muted transition-colors hover:bg-ed-subtle hover:text-ed-ink">
                        <X className="size-5" />
                    </button>
                </div>
                <div className="scroll-light overflow-y-auto p-4">{children}</div>
            </div>
        </div>
    );
}
