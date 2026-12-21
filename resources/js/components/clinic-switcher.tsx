import { router, usePage } from '@inertiajs/react';
import { Building2, Check, ChevronsUpDown } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarMenuButton } from '@/components/ui/sidebar';

type ClinicSwitcherProps = {
    compact?: boolean;
};

export function ClinicSwitcher({ compact = false }: ClinicSwitcherProps) {
    const { tenancy } = usePage().props;
    const { currentClinic, currentMembership, clinics } = tenancy;

    if (!currentClinic) {
        return null;
    }

    const handleSwitch = (clinicId: number) => {
        if (clinicId === currentClinic.id) {
            return;
        }

        router.post(
            '/clinics/switch',
            { clinic_id: clinicId },
            { preserveScroll: true },
        );
    };

    const triggerContent = compact ? (
        <button
            type="button"
            className="quantum-circle-btn flex items-center gap-2.5 rounded-full px-3 py-1.5 text-left text-xs transition"
        >
            {currentClinic.logo_url ? (
                <img
                    src={currentClinic.logo_url}
                    alt={currentClinic.name}
                    className="size-6 shrink-0 rounded-full border border-border/60 bg-white object-contain p-0.5"
                />
            ) : (
                <span
                    className="flex size-6 shrink-0 items-center justify-center rounded-full text-white"
                    style={{
                        backgroundColor:
                            currentMembership?.color_hex ?? '#0d9488',
                    }}
                >
                    <Building2 className="size-3.5" />
                </span>
            )}
            <div className="min-w-0 leading-tight">
                <span className="block max-w-[150px] truncate text-xs font-semibold text-foreground">
                    {currentClinic.name}
                </span>
                <span className="hidden max-w-[150px] truncate text-[10px] text-muted-foreground sm:block">
                    {currentMembership?.role_label ??
                        currentClinic.organization_name}
                </span>
            </div>
            {clinics.length > 1 && (
                <ChevronsUpDown className="size-3.5 shrink-0 text-muted-foreground" />
            )}
        </button>
    ) : (
        <SidebarMenuButton
            size="lg"
            className="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground"
        >
            {currentClinic.logo_url ? (
                <img
                    src={currentClinic.logo_url}
                    alt={currentClinic.name}
                    className="aspect-square size-8 rounded-lg border border-border bg-white object-contain p-0.5"
                />
            ) : (
                <div
                    className="flex aspect-square size-8 items-center justify-center rounded-lg text-white"
                    style={{
                        backgroundColor:
                            currentMembership?.color_hex ?? '#0d9488',
                    }}
                >
                    <Building2 className="size-4" />
                </div>
            )}
            <div className="grid flex-1 text-left text-sm leading-tight">
                <span className="truncate font-semibold">
                    {currentClinic.name}
                </span>
                <span className="truncate text-xs text-muted-foreground">
                    {currentMembership?.role_label ??
                        currentClinic.organization_name}
                </span>
            </div>
            {clinics.length > 1 && (
                <ChevronsUpDown className="ml-auto size-4" />
            )}
        </SidebarMenuButton>
    );

    if (clinics.length <= 1) {
        return triggerContent;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>{triggerContent}</DropdownMenuTrigger>
            <DropdownMenuContent
                className="min-w-60 rounded-lg"
                align="start"
                sideOffset={6}
            >
                <DropdownMenuLabel className="text-xs text-muted-foreground">
                    Le tue sedi QuantumClinik
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                {clinics.map((clinic) => (
                    <DropdownMenuItem
                        key={clinic.id}
                        onClick={() => handleSwitch(clinic.id)}
                        className="flex cursor-pointer items-center justify-between gap-2 py-2"
                    >
                        <div className="flex items-center gap-2.5 overflow-hidden">
                            <span
                                className="size-2.5 shrink-0 rounded-full"
                                style={{ backgroundColor: clinic.color_hex }}
                            />
                            <div className="min-w-0">
                                <div className="truncate text-sm font-medium">
                                    {clinic.name}
                                </div>
                                <div className="truncate text-xs text-muted-foreground">
                                    {clinic.role_label}
                                    {clinic.city ? ` · ${clinic.city}` : ''}
                                </div>
                            </div>
                        </div>
                        {clinic.id === currentClinic.id && (
                            <Check className="size-4 shrink-0 text-teal-600" />
                        )}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
