import { router } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';
import { useEffect, useRef } from 'react';

import { confirmDialog } from '@/components/admin/confirm';
import { Button } from '@/components/ui/button';

/**
 * Warns before leaving a form with unsaved edits: closing the tab, and moving to another page
 * inside the app. Saving, or discarding with the bar below, clears the warning.
 */
export function useUnsavedChanges(dirty: boolean) {
    const leaving = useRef(false);

    useEffect(() => {
        if (!dirty) {
            return;
        }

        const beforeUnload = (e: BeforeUnloadEvent) => {
            e.preventDefault();
        };
        window.addEventListener('beforeunload', beforeUnload);

        // Only real page changes: form saves (non-GET) and in-page refreshes (same URL) pass through.
        const stop = router.on('before', (event) => {
            const visit = event.detail.visit;
            const sameUrl = visit.url.pathname === window.location.pathname;

            if (leaving.current || visit.method !== 'get' || sameUrl) {
                return;
            }

            void confirmDialog({
                title: 'Leave without saving?',
                description: 'You have changes that have not been saved. They will be lost.',
                confirm: 'Leave page',
                cancel: 'Keep editing',
                destructive: true,
            }).then((ok) => {
                if (ok) {
                    leaving.current = true;
                    router.visit(visit.url.pathname + visit.url.search);
                }
            });

            return false;
        });

        return () => {
            window.removeEventListener('beforeunload', beforeUnload);
            stop();
        };
    }, [dirty]);
}

/** A bar that appears at the bottom while a form has unsaved changes. Put it inside the <form>. */
export function SaveBar({
    dirty,
    processing,
    onDiscard,
    label = 'Save',
}: {
    dirty: boolean;
    processing: boolean;
    onDiscard: () => void;
    label?: string;
}) {
    useUnsavedChanges(dirty);

    if (!dirty) {
        return null;
    }

    return (
        <div
            role="region"
            aria-label="Unsaved changes"
            className="fixed inset-x-0 bottom-0 z-30 flex justify-center px-4 pb-4 md:left-[var(--sidebar-width)] group-data-[state=collapsed]/sidebar-wrapper:md:left-[var(--sidebar-width-icon)]"
        >
            <div className="flex w-full max-w-xl animate-in items-center gap-3 rounded-xl bg-foreground px-4 py-2.5 text-background shadow-pop duration-200 slide-in-from-bottom-4">
                <p className="flex-1 text-sm font-medium">You have unsaved changes</p>
                <Button type="button" variant="ghost" size="sm" onClick={onDiscard} disabled={processing} className="text-background hover:bg-background/15 hover:text-background">
                    Discard
                </Button>
                <Button type="submit" size="sm" disabled={processing}>
                    {processing && <Loader2 className="animate-spin" />}
                    {label}
                </Button>
            </div>
        </div>
    );
}
