import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { SidebarProvider } from '@/components/ui/sidebar';
import type { AppVariant } from '@/types';

type Props = {
    children: ReactNode;
    variant?: AppVariant;
};

export function AppShell({ children, variant = 'sidebar' }: Props) {
    const isOpen = usePage().props.sidebarOpen;

    if (variant === 'header') {
        return (
            <div className="relative flex min-h-screen w-full flex-col">
                <div aria-hidden="true" className="quantum-backdrop" />
                <div className="relative z-10 flex min-h-screen w-full flex-col">
                    {children}
                </div>
            </div>
        );
    }

    return (
        <div className="relative min-h-svh w-full">
            <div aria-hidden="true" className="quantum-backdrop" />
            <SidebarProvider
                defaultOpen={isOpen}
                className="relative z-10 bg-transparent"
            >
                {children}
            </SidebarProvider>
        </div>
    );
}
