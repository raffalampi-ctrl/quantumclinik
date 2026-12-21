import { Link, usePage } from '@inertiajs/react';
import {
    Bot,
    CalendarDays,
    CreditCard,
    Crown,
    FileSpreadsheet,
    FolderHeart,
    Landmark,
    LayoutGrid,
    Megaphone,
    Package,
    ShieldCheck,
    SlidersHorizontal,
    Stethoscope,
} from 'lucide-react';
import { ClinicSwitcher } from '@/components/clinic-switcher';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const { auth, tenancy } = usePage().props;
    const permissions = tenancy.currentMembership?.permissions ?? {};
    const modules = tenancy.currentClinic?.enabled_modules ?? {};
    const hasModule = (key: string) => modules[key] !== false;

    const mainNavItems: NavItem[] = [
        {
            title: 'Dashboard Studio',
            href: dashboard(),
            icon: LayoutGrid,
        },
        ...(hasModule('agenda')
            ? [
                  {
                      title: "Agenda & Sala d'Attesa",
                      href: '/agenda',
                      icon: CalendarDays,
                  },
              ]
            : []),
        ...(hasModule('patients')
            ? [
                  {
                      title: 'Pazienti & Cartelle',
                      href: '/patients',
                      icon: FolderHeart,
                  },
              ]
            : []),
        ...(hasModule('doctor_app')
            ? [
                  {
                      title: 'App Dottore (PWA)',
                      href: '/doctor',
                      icon: Stethoscope,
                  },
              ]
            : []),
        ...(permissions.view_voice_calls && hasModule('voice_ai')
            ? [
                  {
                      title: 'Chiamate AI & WhatsApp',
                      href: '/voice-calls',
                      icon: Bot,
                  },
              ]
            : []),
        ...(permissions.manage_settings
            ? [
                  {
                      title: hasModule('chairs')
                          ? 'Poltrone & Moduli'
                          : 'Moduli & Risorse',
                      href: '/clinic-resources',
                      icon: SlidersHorizontal,
                  },
              ]
            : []),
        ...(permissions.manage_inventory && hasModule('inventory')
            ? [
                  {
                      title: 'Magazzino & Ordini',
                      href: '/inventory',
                      icon: Package,
                  },
              ]
            : []),
        ...(hasModule('partner_news')
            ? [
                  {
                      title: 'Novità & Partner',
                      href: '/novita',
                      icon: Megaphone,
                      badge:
                          (tenancy.partnerNewsCount ?? 0) > 0
                              ? tenancy.partnerNewsCount
                              : undefined,
                  },
              ]
            : []),
        ...(permissions.manage_billing && hasModule('reconciliation')
            ? [
                  {
                      title: 'Riconciliazione & Banca',
                      href: '/reconciliation',
                      icon: Landmark,
                  },
                  {
                      title: 'Fatture & Bilancio',
                      href: '/fatturaquantum',
                      icon: FileSpreadsheet,
                  },
              ]
            : []),
        ...(permissions.manage_billing
            ? [
                  {
                      title: 'Piano & Consumi AI',
                      href: '/billing',
                      icon: CreditCard,
                  },
              ]
            : []),
        ...(permissions.view_audit_logs
            ? [
                  {
                      title: 'Audit GDPR',
                      href: '/audit-logs',
                      icon: ShieldCheck,
                  },
              ]
            : []),
        ...(auth.user.is_super_admin
            ? [
                  {
                      title: 'Super-Admin SaaS',
                      href: '/admin',
                      icon: Crown,
                  },
              ]
            : []),
    ];

    return (
        <Sidebar
            collapsible="icon"
            variant="floating"
            className="[&_[data-sidebar=sidebar]]:rounded-2xl [&_[data-sidebar=sidebar]]:border-border/80 [&_[data-sidebar=sidebar]]:bg-sidebar [&_[data-sidebar=sidebar]]:shadow-[inset_0_1px_0_rgba(255,255,255,0.22),0_20px_48px_-20px_rgba(0,0,0,0.55)] [&_[data-sidebar=sidebar]]:backdrop-blur-2xl"
        >
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        {tenancy.currentClinic ? (
                            <ClinicSwitcher />
                        ) : (
                            <Link
                                href={dashboard()}
                                className="flex items-center gap-2 px-2 py-1.5 text-sm font-semibold"
                            >
                                QuantumClinik
                            </Link>
                        )}
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
