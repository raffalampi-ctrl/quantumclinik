import { Link } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="relative flex min-h-svh flex-col items-center justify-center p-6 md:p-10">
            <div aria-hidden="true" className="quantum-backdrop" />
            <div className="relative z-10 w-full max-w-md">
                <div className="quantum-glass-card flex flex-col gap-7 rounded-[28px] border border-border/70 bg-card/85 p-7 md:p-9">
                    <div className="flex flex-col items-center gap-4">
                        <Link
                            href={home()}
                            className="quantum-pill-dock inline-flex items-center gap-2.5 rounded-full px-4 py-2 text-sm font-semibold text-white transition hover:opacity-95"
                        >
                            <span className="flex size-6 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                <AppLogoIcon className="size-4 fill-current" />
                            </span>
                            <span>QuantumClinik</span>
                        </Link>

                        <div className="space-y-1.5 text-center">
                            <h1 className="text-2xl font-semibold tracking-tight">
                                {title}
                            </h1>
                            <p className="text-center text-sm text-muted-foreground">
                                {description}
                            </p>
                        </div>
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}
