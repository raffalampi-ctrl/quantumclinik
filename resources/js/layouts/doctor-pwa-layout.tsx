import { Link, usePage } from '@inertiajs/react';
import { Building2, CalendarDays, Coins, FolderHeart, Mic } from 'lucide-react';
import type { ReactNode } from 'react';
import { ClinicSwitcher } from '@/components/clinic-switcher';

type DoctorPwaLayoutProps = {
    children: ReactNode;
};

export default function DoctorPwaLayout({ children }: DoctorPwaLayoutProps) {
    const { auth, tenancy } = usePage().props;
    const clinicLogo = tenancy.currentClinic?.logo_url;

    return (
        <div className="flex min-h-svh flex-col bg-background text-foreground">
            <header className="sticky top-0 z-30 border-b border-border bg-background/95 backdrop-blur">
                <div className="mx-auto flex h-14 max-w-3xl items-center justify-between gap-3 px-4">
                    <div className="flex items-center gap-2.5">
                        {clinicLogo ? (
                            <img
                                src={clinicLogo}
                                alt={tenancy.currentClinic?.name ?? 'Clinica'}
                                className="size-8 rounded-lg border border-border bg-white object-contain p-0.5"
                            />
                        ) : (
                            <div className="flex size-8 items-center justify-center rounded-lg bg-teal-600 text-xs font-bold text-white">
                                QC
                            </div>
                        )}
                        <div className="leading-tight">
                            <p className="text-xs font-semibold tracking-tight">
                                {tenancy.currentClinic?.name ?? 'QuantumClinik'}
                            </p>
                            <p className="text-[11px] text-muted-foreground">
                                {auth.user.name}
                            </p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2">
                        <ClinicSwitcher compact />
                        <Link
                            href="/dashboard"
                            className="inline-flex items-center gap-1 rounded-lg border border-border px-2.5 py-1.5 text-xs font-medium text-muted-foreground transition hover:bg-accent hover:text-foreground"
                            title="Torna alla vista Segreteria"
                        >
                            <Building2 className="size-3.5" />
                            <span className="hidden sm:inline">Studio</span>
                        </Link>
                    </div>
                </div>
            </header>

            <main className="mx-auto w-full max-w-3xl flex-1 px-4 pt-4 pb-24">
                {children}
            </main>

            <nav
                aria-label="Navigazione App Dottore"
                className="fixed right-0 bottom-0 left-0 z-30 border-t border-border bg-background/95 backdrop-blur"
            >
                <div className="mx-auto grid max-w-3xl grid-cols-4 px-2 py-2 text-[11px]">
                    <Link
                        href="/doctor"
                        className="flex flex-col items-center gap-1 rounded-md py-1 font-medium text-teal-600 dark:text-teal-400"
                    >
                        <CalendarDays className="size-5" />
                        <span>Oggi</span>
                    </Link>
                    <Link
                        href="/patients"
                        className="flex flex-col items-center gap-1 rounded-md py-1 text-muted-foreground transition hover:text-foreground"
                    >
                        <FolderHeart className="size-5" />
                        <span>Cartelle</span>
                    </Link>
                    <Link
                        href="/doctor/scribe"
                        className="flex flex-col items-center gap-1 rounded-md py-1 text-muted-foreground transition hover:text-foreground"
                    >
                        <Mic className="size-5" />
                        <span>AI Scribe</span>
                    </Link>
                    <Link
                        href="/doctor/commissions"
                        className="flex flex-col items-center gap-1 rounded-md py-1 text-muted-foreground transition hover:text-foreground"
                    >
                        <Coins className="size-5" />
                        <span>Compensi</span>
                    </Link>
                </div>
            </nav>
        </div>
    );
}
