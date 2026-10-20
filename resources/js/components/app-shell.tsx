import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useEffect } from 'react';
import { ConfirmProvider } from '@/components/admin/confirm';
import { SidebarProvider } from '@/components/ui/sidebar';
import type { AppVariant } from '@/types';

type Props = {
    children: ReactNode;
    variant?: AppVariant;
};

export function AppShell({ children, variant = 'sidebar' }: Props) {
    const isOpen = usePage().props.sidebarOpen;

    // The dashboard's text scale lives on <html> (see app.css), so dialogs and menus outside the page follow it.
    useEffect(() => {
        document.documentElement.classList.add('dash');

        return () => document.documentElement.classList.remove('dash');
    }, []);

    if (variant === 'header') {
        return <div className="flex min-h-screen w-full flex-col">{children}</div>;
    }

    return (
        <ConfirmProvider>
            <SidebarProvider defaultOpen={isOpen}>{children}</SidebarProvider>
        </ConfirmProvider>
    );
}
