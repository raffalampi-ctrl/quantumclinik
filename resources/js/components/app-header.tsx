import { Link, router, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    Bot,
    BrainCircuit,
    CalendarDays,
    ClipboardCheck,
    CreditCard,
    Crown,
    Database,
    FileSignature,
    FileSpreadsheet,
    FlaskConical,
    FolderHeart,
    Grip,
    Landmark,
    LayoutGrid,
    Megaphone,
    Menu,
    MessageSquareLock,
    Moon,
    Package,
    RefreshCw,
    ShieldCheck,
    SlidersHorizontal,
    Sparkles,
    Stethoscope,
    Sun,
    TrendingUp,
} from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { ClinicSwitcher } from '@/components/clinic-switcher';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { UserMenuContent } from '@/components/user-menu-content';
import { useAppearance } from '@/hooks/use-appearance';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useInitials } from '@/hooks/use-initials';
import { cn, toUrl } from '@/lib/utils';
import { dashboard } from '@/routes';
import type { BreadcrumbItem, NavItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

export function AppHeader({ breadcrumbs = [] }: Props) {
    const page = usePage();
    const { auth, tenancy } = page.props;
    const getInitials = useInitials();
    const { isCurrentUrl } = useCurrentUrl();
    const { resolvedAppearance, updateAppearance } = useAppearance();

    const permissions = tenancy.currentMembership?.permissions ?? {};
    const modules = tenancy.currentClinic?.enabled_modules ?? {};
    const hasModule = (key: string) => modules[key] !== false;

    // 1. Primary navigation inside the signature dark floating pill capsule
    const primaryNavItems: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        },
        ...(hasModule('agenda')
            ? [
                  {
                      title: 'Agenda',
                      href: '/agenda',
                      icon: CalendarDays,
                  },
              ]
            : []),
        ...(hasModule('patients')
            ? [
                  {
                      title: 'Pazienti',
                      href: '/patients',
                      icon: FolderHeart,
                  },
              ]
            : []),
        ...(hasModule('doctor_app')
            ? [
                  {
                      title: 'App Dottore',
                      href: '/doctor',
                      icon: Stethoscope,
                  },
              ]
            : []),
        ...(permissions.manage_billing && hasModule('reconciliation')
            ? [
                  {
                      title: 'Fatture & Bilancio',
                      href: '/fatturaquantum',
                      icon: FileSpreadsheet,
                  },
              ]
            : []),
    ];

    // 2. Secondary utility modules rendered as sleek circular frosted icon buttons next to the pill
    const utilityNavItems: NavItem[] = [
        {
            title: 'Preventivatore Multi-Opzione',
            href: '/quotes',
            icon: Sparkles,
        },
        {
            title: 'Copilota AI Margini',
            href: '/copilot',
            icon: BrainCircuit,
        },
        {
            title: 'Chat Cifrata GDPR',
            href: '/messages',
            icon: MessageSquareLock,
        },
        {
            title: 'Laboratorio Protesico & MDR',
            href: '/lab-orders',
            icon: FlaskConical,
        },
        {
            title: 'Consensi, Ricette, Autoclave & 730',
            href: '/compliance',
            icon: FileSignature,
        },
        {
            title: 'Recall 6 Mesi, Rate & Recensioni',
            href: '/growth',
            icon: TrendingUp,
        },
        {
            title: 'Poltrona & Sala ASO',
            href: '/aso',
            icon: ClipboardCheck,
        },
        {
            title: 'Importatore CSV (OrisDent/XDent)',
            href: '/importer',
            icon: Database,
        },
        ...(permissions.view_voice_calls && hasModule('voice_ai')
            ? [
                  {
                      title: 'Chiamate AI & WhatsApp',
                      href: '/voice-calls',
                      icon: Bot,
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
        ...(permissions.manage_billing && hasModule('reconciliation')
            ? [
                  {
                      title: 'Riconciliazione & Banca',
                      href: '/reconciliation',
                      icon: Landmark,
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

    const allMobileNavItems: NavItem[] = [
        ...primaryNavItems,
        ...utilityNavItems,
    ];

    const toggleTheme = () => {
        updateAppearance(resolvedAppearance === 'dark' ? 'light' : 'dark');
    };

    const handleRefresh = () => {
        router.reload();
    };

    const parentBreadcrumb =
        breadcrumbs.length > 1 ? breadcrumbs[breadcrumbs.length - 2] : null;

    return (
        <>
            <header className="sticky top-0 z-30 w-full border-b border-border/35 bg-background/78 px-3 py-2.5 backdrop-blur-2xl md:px-6">
                <div className="mx-auto flex max-w-[1440px] items-center justify-between gap-3">
                    {/* Left: Mobile Menu + Brand / Clinic Switcher */}
                    <div className="flex min-w-0 items-center gap-2">
                        <div className="xl:hidden">
                            <Sheet>
                                <SheetTrigger asChild>
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        className="quantum-circle-btn size-10 rounded-full"
                                        aria-label="Apri menu"
                                    >
                                        <Menu className="size-4" />
                                    </Button>
                                </SheetTrigger>
                                <SheetContent
                                    side="left"
                                    className="flex h-full w-72 flex-col justify-between bg-card/95 backdrop-blur-2xl"
                                >
                                    <SheetTitle className="sr-only">
                                        Navigazione QuantumClinik
                                    </SheetTitle>
                                    <SheetHeader className="flex flex-row items-center gap-2.5 border-b border-border/60 pb-4 text-left">
                                        <span className="flex size-8 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                            <AppLogoIcon className="size-4 fill-current" />
                                        </span>
                                        <span className="text-base font-semibold tracking-tight">
                                            QuantumClinik
                                        </span>
                                    </SheetHeader>
                                    <nav className="flex flex-1 flex-col gap-1 overflow-y-auto py-4">
                                        {allMobileNavItems.map((item) => {
                                            const active = isCurrentUrl(
                                                item.href,
                                            );
                                            const Icon = item.icon;
                                            return (
                                                <Link
                                                    key={item.title}
                                                    href={item.href}
                                                    className={cn(
                                                        'flex items-center justify-between rounded-full px-4 py-2.5 text-sm font-medium transition',
                                                        active
                                                            ? 'bg-primary text-primary-foreground shadow-xs'
                                                            : 'text-foreground/85 hover:bg-accent',
                                                    )}
                                                >
                                                    <span className="flex items-center gap-3">
                                                        {Icon && (
                                                            <Icon className="size-4 shrink-0" />
                                                        )}
                                                        <span>
                                                            {item.title}
                                                        </span>
                                                    </span>
                                                    {item.badge !==
                                                        undefined && (
                                                        <span className="rounded-full bg-background/90 px-2 py-0.5 text-[11px] font-semibold text-foreground">
                                                            {item.badge}
                                                        </span>
                                                    )}
                                                </Link>
                                            );
                                        })}
                                    </nav>
                                </SheetContent>
                            </Sheet>
                        </div>

                        {tenancy.currentClinic ? (
                            <ClinicSwitcher compact />
                        ) : (
                            <Link
                                href={dashboard()}
                                className="quantum-circle-btn inline-flex items-center gap-2 rounded-full px-3.5 py-2 text-sm font-semibold"
                            >
                                <AppLogoIcon className="size-4 fill-current text-primary" />
                                <span>QuantumClinik</span>
                            </Link>
                        )}
                    </div>

                    {/* Center: Signature Dark Petrol Pill Capsule + Circular Frosted Utility Icons */}
                    <div className="hidden items-center gap-2.5 xl:flex">
                        <nav
                            aria-label="Navigazione principale"
                            className="quantum-pill-dock flex items-center gap-1 rounded-full p-1.5"
                        >
                            {primaryNavItems.map((item) => {
                                const active = isCurrentUrl(item.href);
                                return (
                                    <Link
                                        key={item.title}
                                        href={item.href}
                                        prefetch
                                        className={cn(
                                            'inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs font-medium whitespace-nowrap transition-all',
                                            active
                                                ? 'bg-primary text-primary-foreground shadow-sm'
                                                : 'text-slate-300 hover:bg-white/10 hover:text-white',
                                        )}
                                    >
                                        {active && (
                                            <span className="size-1.5 rounded-full bg-current opacity-90" />
                                        )}
                                        <span>{item.title}</span>
                                    </Link>
                                );
                            })}
                        </nav>

                        {/* Circular Icon Row (6 top quick icons + clean "Tutti i Moduli" launcher popover) */}
                        {utilityNavItems.length > 0 && (
                            <div className="flex items-center gap-1.5">
                                {utilityNavItems.slice(0, 6).map((item) => {
                                    const active = isCurrentUrl(item.href);
                                    const Icon = item.icon;
                                    return (
                                        <Tooltip key={item.title}>
                                            <TooltipTrigger asChild>
                                                <Link
                                                    href={item.href}
                                                    prefetch
                                                    aria-label={item.title}
                                                    className={cn(
                                                        'relative inline-flex size-10 items-center justify-center rounded-full transition-all',
                                                        active
                                                            ? 'bg-primary text-primary-foreground shadow-sm'
                                                            : 'quantum-circle-btn text-foreground/80 hover:text-foreground',
                                                    )}
                                                >
                                                    {Icon && (
                                                        <Icon className="size-4" />
                                                    )}
                                                    {item.badge !==
                                                        undefined && (
                                                        <span className="absolute -top-0.5 -right-0.5 flex min-w-4 items-center justify-center rounded-full bg-primary px-1 text-[10px] font-bold text-primary-foreground ring-2 ring-background">
                                                            {item.badge}
                                                        </span>
                                                    )}
                                                </Link>
                                            </TooltipTrigger>
                                            <TooltipContent sideOffset={8}>
                                                <p>{item.title}</p>
                                            </TooltipContent>
                                        </Tooltip>
                                    );
                                })}

                                {utilityNavItems.length > 6 && (
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <button
                                                type="button"
                                                aria-label="Tutti i moduli"
                                                title="Tutti i moduli QuantumClinik"
                                                className="quantum-circle-btn inline-flex size-10 items-center justify-center rounded-full text-foreground/80 hover:text-foreground"
                                            >
                                                <Grip className="size-4" />
                                            </button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent
                                            align="end"
                                            sideOffset={8}
                                            className="w-64 rounded-2xl p-1.5"
                                        >
                                            <DropdownMenuLabel className="text-xs text-muted-foreground">
                                                Altri Moduli &amp; Strumenti
                                            </DropdownMenuLabel>
                                            <DropdownMenuSeparator />
                                            {utilityNavItems
                                                .slice(6)
                                                .map((item) => {
                                                    const Icon = item.icon;
                                                    const active = isCurrentUrl(
                                                        item.href,
                                                    );
                                                    return (
                                                        <DropdownMenuItem
                                                            key={item.title}
                                                            asChild
                                                        >
                                                            <Link
                                                                href={item.href}
                                                                className={cn(
                                                                    'flex w-full cursor-pointer items-center justify-between gap-2 rounded-xl px-2.5 py-2 text-xs font-medium',
                                                                    active &&
                                                                        'bg-primary/15 text-primary',
                                                                )}
                                                            >
                                                                <span className="flex items-center gap-2.5">
                                                                    {Icon && (
                                                                        <Icon className="size-4 shrink-0" />
                                                                    )}
                                                                    <span>
                                                                        {
                                                                            item.title
                                                                        }
                                                                    </span>
                                                                </span>
                                                                {item.badge !==
                                                                    undefined && (
                                                                    <span className="rounded-full bg-primary px-1.5 py-0.5 text-[10px] font-bold text-primary-foreground">
                                                                        {
                                                                            item.badge
                                                                        }
                                                                    </span>
                                                                )}
                                                            </Link>
                                                        </DropdownMenuItem>
                                                    );
                                                })}
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                )}
                            </div>
                        )}
                    </div>

                    {/* Right: Refresh, Theme Toggle & Circular User Avatar */}
                    <div className="flex items-center gap-1.5">
                        <Tooltip>
                            <TooltipTrigger asChild>
                                <button
                                    type="button"
                                    onClick={handleRefresh}
                                    aria-label="Aggiorna dati"
                                    className="quantum-circle-btn hidden size-10 items-center justify-center rounded-full text-foreground/80 hover:text-foreground sm:inline-flex"
                                >
                                    <RefreshCw className="size-4" />
                                </button>
                            </TooltipTrigger>
                            <TooltipContent sideOffset={8}>
                                <p>Aggiorna dati</p>
                            </TooltipContent>
                        </Tooltip>

                        <Tooltip>
                            <TooltipTrigger asChild>
                                <button
                                    type="button"
                                    onClick={toggleTheme}
                                    aria-label="Cambia tema chiaro o scuro"
                                    className="quantum-circle-btn inline-flex size-10 items-center justify-center rounded-full text-foreground/80 hover:text-foreground"
                                >
                                    {resolvedAppearance === 'dark' ? (
                                        <Sun className="size-4" />
                                    ) : (
                                        <Moon className="size-4" />
                                    )}
                                </button>
                            </TooltipTrigger>
                            <TooltipContent sideOffset={8}>
                                <p>
                                    {resolvedAppearance === 'dark'
                                        ? 'Passa al tema chiaro'
                                        : 'Passa al tema scuro'}
                                </p>
                            </TooltipContent>
                        </Tooltip>

                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <button
                                    type="button"
                                    aria-label="Profilo utente"
                                    className="quantum-circle-btn inline-flex size-10 items-center justify-center rounded-full p-0.5 transition"
                                >
                                    <Avatar className="size-8 overflow-hidden rounded-full">
                                        <AvatarImage
                                            src={auth.user.avatar}
                                            alt={auth.user.name}
                                        />
                                        <AvatarFallback className="rounded-full bg-primary/15 text-xs font-semibold text-primary">
                                            {getInitials(auth.user.name)}
                                        </AvatarFallback>
                                    </Avatar>
                                </button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent
                                className="w-60 rounded-2xl"
                                align="end"
                                sideOffset={8}
                            >
                                <UserMenuContent user={auth.user} />
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                </div>

                {/* Secondary pill-navigation strip on compact & medium screens (sm..xl) */}
                <div className="mx-auto mt-2.5 flex max-w-[1440px] items-center justify-center gap-2 xl:hidden">
                    <div className="quantum-pill-dock flex max-w-full items-center gap-1 overflow-x-auto rounded-full p-1">
                        {primaryNavItems.map((item) => {
                            const active = isCurrentUrl(item.href);
                            return (
                                <Link
                                    key={item.title}
                                    href={item.href}
                                    className={cn(
                                        'inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-medium whitespace-nowrap transition',
                                        active
                                            ? 'bg-primary text-primary-foreground'
                                            : 'text-slate-300 hover:bg-white/10 hover:text-white',
                                    )}
                                >
                                    {active && (
                                        <span className="size-1.5 rounded-full bg-current opacity-90" />
                                    )}
                                    <span>{item.title}</span>
                                </Link>
                            );
                        })}
                    </div>
                </div>
            </header>

            {/* Non-sticky Back-Button + Breadcrumb Trail matching reference sub-header */}
            {breadcrumbs.length > 1 && (
                <div className="mx-auto mt-3 flex w-full max-w-[1440px] items-center gap-2.5 px-4 md:px-6">
                    {parentBreadcrumb && (
                        <Link
                            href={toUrl(parentBreadcrumb.href)}
                            className="quantum-circle-btn inline-flex size-8 items-center justify-center rounded-full text-foreground/80 hover:text-foreground"
                            aria-label="Torna indietro"
                        >
                            <ArrowLeft className="size-3.5" />
                        </Link>
                    )}
                    <Breadcrumbs breadcrumbs={breadcrumbs} />
                </div>
            )}
        </>
    );
}
