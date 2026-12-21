export type ClinicSummary = {
    id: number;
    name: string;
    slug: string;
    facility_type: string;
    facility_type_label: string;
    enabled_modules: Record<string, boolean>;
    logo_url: string | null;
    city: string | null;
    organization_name: string;
    ai_virtual_phone: string | null;
};

export type ClinicMembershipInfo = {
    role: string;
    role_label: string;
    permissions: Record<string, boolean>;
    default_workspace: 'reception' | 'doctor';
    color_hex: string;
};

export type ClinicSwitcherItem = {
    id: number;
    name: string;
    slug: string;
    facility_type: string;
    facility_type_label: string;
    logo_url: string | null;
    city: string | null;
    organization_name: string;
    role: string;
    role_label: string;
    color_hex: string;
    default_workspace: string;
};

export type TenancySharedProps = {
    currentClinic: ClinicSummary | null;
    currentMembership: ClinicMembershipInfo | null;
    clinics: ClinicSwitcherItem[];
    partnerNewsCount?: number;
};
