import { Link, usePage } from '@inertiajs/react';
import { Building2, CalendarDays, Coins, FolderHeart, Mic } from 'lucide-react';
import type { ReactNode } from 'react';
import { ClinicSwitcher } from '@/components/clinic-switcher';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';

type DoctorPwaLayoutProps = {
    children: ReactNode;
};

export default function DoctorPwaLayout({ children }: DoctorPwaLayoutProps) {
    const { auth, tenancy } = usePage().props;
    const { isCurrentUrl } = useCurrentUrl();
    const clinicLogo = tenancy.currentClinic?.logo_url;

    const navItems = [
        { title: 'Oggi', href: '/doctor', icon: CalendarDays },
        { title: 'Cartelle', href: '/patients', icon: FolderHeart },
        { title: 'AI Scribe', href: '/doctor/scribe', icon: Mic },
        { title: 'Compensi', href: '/doctor/commissions', icon: Coins },
    ];

    return (
        <div className="relative flex min-h-svh flex-col text-foreground">
            <div aria-hidden="true" className="quantum-backdrop" />

            <header className="sticky top-0 z-30 px-3 pt-3 pb-2">
                <div className="mx-auto flex max-w-4xl items-center justify-between gap-3">
                    <div className="quantum-circle-btn flex items-center gap-2.5 rounded-full px-3 py-1.5">
                        {clinicLogo ? (
                            <img
                                src={clinicLogo}
                                alt={tenancy.currentClinic?.name ?? 'Clinica'}
                                className="size-7 rounded-full border border-border/60 bg-white object-contain p-0.5"
                            />
                        ) : (
                            <div className="flex size-7 items-center justify-center rounded-full bg-primary text-[11px] font-bold text-primary-foreground">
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
                            className="quantum-circle-btn inline-flex items-center gap-1.5 rounded-full px-3.5 py-2 text-xs font-medium text-foreground/85 hover:text-foreground"
                            title="Torna alla vista Studio"
                        >
                            <Building2 className="size-3.5" />
                            <span className="hidden sm:inline">Studio</span>
                        </Link>
                    </div>
                </div>
            </header>

            <main className="relative z-10 mx-auto w-full max-w-4xl flex-1 px-4 pt-3 pb-28">
                {children}
            </main>

            <nav
                aria-label="Navigazione App Dottore"
                className="pointer-events-none fixed right-0 bottom-4 left-0 z-30 flex justify-center px-4"
            >
                <div className="quantum-pill-dock pointer-events-auto flex items-center gap-1 rounded-full p-1.5">
                    {navItems.map((item) => {
                        const active = isCurrentUrl(item.href);
                        const Icon = item.icon;
                        return (
                            <Link
                                key={item.href}
                                href={item.href}
                                className={cn(
                                    'flex items-center gap-2 rounded-full px-4 py-2 text-xs font-medium transition-all',
                                    active
                                        ? 'bg-primary text-primary-foreground shadow-sm'
                                        : 'text-slate-300 hover:bg-white/10 hover:text-white',
                                )}
                            >
                                <Icon className="size-4" />
                                <span>{item.title}</span>
                            </Link>
                        );
                    })}
                </div>
            </nav>
        </div>
    );
}
