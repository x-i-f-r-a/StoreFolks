import { AlertTriangle, CheckCircle2, Info, Loader2, SlidersHorizontal } from 'lucide-react';
import type { ComponentType, FormEvent, ReactNode } from 'react';
import { useCallback, useEffect, useRef, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
import { cn } from '@/lib/utils';

/**
 * The one modal for the whole dashboard. Pick the kind that fits what the person is doing:
 *
 *   form     collect or change something (settings, a rate, a reply). Saves with a primary button.
 *   info     read something and close (a summary, a report).
 *   danger   confirm something that cannot be undone (cancel an order, delete). Red action.
 *   success  tell them it worked and what happens next.
 *
 * The header and the buttons stay in view and only the middle scrolls, so a long form never pushes its Save button off
 * the screen, on a phone or a short window. A line appears above or below the middle when there is more to scroll to.
 *
 * Give it `onSubmit` and the whole modal becomes a form, so Enter submits and the buttons live inside it. Use `submit`
 * and `onCancel` for the standard buttons, or `footer` for your own.
 */

type Kind = 'form' | 'info' | 'danger' | 'success';

const kinds: Record<Kind, { icon: ComponentType<{ className?: string }>; chip: string }> = {
    form: { icon: SlidersHorizontal, chip: 'bg-brand-soft text-brand' },
    info: { icon: Info, chip: 'bg-info-soft text-info' },
    danger: { icon: AlertTriangle, chip: 'bg-destructive-soft text-destructive' },
    success: { icon: CheckCircle2, chip: 'bg-success-soft text-success' },
};

const sizes = { sm: 'sm:max-w-sm', md: 'sm:max-w-md', lg: 'sm:max-w-lg', xl: 'sm:max-w-2xl', '2xl': 'sm:max-w-4xl' } as const;

export type ModalProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: ReactNode;
    description?: ReactNode;
    kind?: Kind;
    /** Replaces the kind's default icon; pass `false` for none. */
    icon?: ComponentType<{ className?: string }> | false;
    size?: keyof typeof sizes;
    /** Makes the modal a form. The standard buttons submit it. */
    onSubmit?: (e: FormEvent<HTMLFormElement>) => void;
    /** Standard buttons: a cancel and one main action. */
    submit?: { label: ReactNode; processing?: boolean; disabled?: boolean };
    cancelLabel?: string;
    /** Your own footer instead of the standard buttons. */
    footer?: ReactNode;
    /** Stops Esc, a click outside and the close button from closing it, for example while something is being saved. */
    locked?: boolean;
    children?: ReactNode;
    className?: string;
};

export function Modal({ open, onOpenChange, title, description, kind = 'form', icon, size = 'md', onSubmit, submit, cancelLabel = 'Cancel', footer, locked = false, children, className }: ModalProps) {
    const body = useRef<HTMLDivElement>(null);
    const [edge, setEdge] = useState({ top: false, bottom: false });
    const Icon = icon === false ? null : (icon ?? kinds[kind].icon);

    const measure = useCallback(() => {
        const el = body.current;

        if (el) {
            setEdge({ top: el.scrollTop > 2, bottom: el.scrollTop + el.clientHeight < el.scrollHeight - 2 });
        }
    }, []);

    useEffect(() => {
        const el = body.current;

        if (!open || !el) return;

        measure();
        const observer = new ResizeObserver(measure);
        observer.observe(el);
        Array.from(el.children).forEach((c) => observer.observe(c));

        return () => observer.disconnect();
    }, [open, measure, children]);

    const buttons =
        footer ??
        (submit ? (
            <>
                <Button type="button" variant="outline" onClick={() => onOpenChange(false)} disabled={locked}>
                    {cancelLabel}
                </Button>
                <Button type={onSubmit ? 'submit' : 'button'} variant={kind === 'danger' ? 'destructive' : 'default'} disabled={submit.disabled || submit.processing}>
                    {submit.processing && <Loader2 className="animate-spin" />}
                    {submit.label}
                </Button>
            </>
        ) : null);

    const content = (
        <>
            <header className="flex items-start gap-3.5 px-5 pt-5 pr-12 pb-4 sm:px-6 sm:pt-6">
                {Icon && (
                    <span className={cn('flex size-10 shrink-0 items-center justify-center rounded-xl', kinds[kind].chip)}>
                        <Icon className="size-5" />
                    </span>
                )}
                <div className="min-w-0">
                    <DialogTitle className="text-lg leading-snug font-semibold">{title}</DialogTitle>
                    {description ? <DialogDescription className="mt-1 text-sm leading-relaxed">{description}</DialogDescription> : <DialogDescription className="sr-only">{typeof title === 'string' ? title : 'Dialog'}</DialogDescription>}
                </div>
            </header>

            {children ? (
                <div ref={body} onScroll={measure} className={cn('min-h-0 flex-1 overflow-y-auto overscroll-contain border-y px-5 py-4 transition-[border-color] sm:px-6', edge.top ? 'border-t-border' : 'border-t-transparent', edge.bottom ? 'border-b-border' : 'border-b-transparent')}>
                    <div className="grid gap-4">{children}</div>
                </div>
            ) : (
                <div className="flex-1" />
            )}

            {buttons && <footer className="flex flex-col-reverse gap-2 px-5 py-3.5 sm:flex-row sm:justify-end sm:px-6 sm:py-4">{buttons}</footer>}
        </>
    );

    return (
        <Dialog open={open} onOpenChange={(o) => (locked && !o ? undefined : onOpenChange(o))}>
            <DialogContent showCloseButton={!locked} className={cn('flex max-h-[calc(100svh-2rem)] flex-col gap-0 overflow-hidden p-0', sizes[size], className)}>
                {onSubmit ? (
                    <form onSubmit={onSubmit} className="flex min-h-0 flex-1 flex-col">
                        {content}
                    </form>
                ) : (
                    <div className="flex min-h-0 flex-1 flex-col">{content}</div>
                )}
            </DialogContent>
        </Dialog>
    );
}
