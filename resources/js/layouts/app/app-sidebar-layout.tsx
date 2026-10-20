import { AppContent } from '@/components/app-content';
import { BillingBanner } from '@/components/billing-banner';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import type { AppLayoutProps } from '@/types';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    return (
        <AppShell variant="sidebar">
            <a
                href="#main-content"
                className="sr-only z-50 rounded-md bg-ink px-4 py-2 text-sm font-semibold text-ink-foreground focus:not-sr-only focus:fixed focus:top-3 focus:left-3"
            >
                Skip to content
            </a>
            <AppSidebar />
            <AppContent variant="sidebar" id="main-content" tabIndex={-1} className="min-w-0 overflow-x-clip outline-none">
                <BillingBanner />
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                {children}
            </AppContent>
        </AppShell>
    );
}
