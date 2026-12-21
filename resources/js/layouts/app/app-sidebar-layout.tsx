import { AppContent } from '@/components/app-content';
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
            <AppSidebar />
            <AppContent
                variant="sidebar"
                className="min-w-0 overflow-x-clip border-border/50 bg-background/18 shadow-[inset_0_1px_0_rgba(255,255,255,0.12),0_24px_60px_-24px_rgba(0,0,0,0.5)] backdrop-blur-[3px] md:my-2 md:mr-2 md:min-h-[calc(100svh-1rem)] md:rounded-2xl md:border dark:bg-background/20"
            >
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                {children}
            </AppContent>
        </AppShell>
    );
}
