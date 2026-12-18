import { Head, Link } from '@inertiajs/react';
import {
    Building2,
    PhoneCall,
    ShieldCheck,
    Stethoscope,
    Users,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { dashboard } from '@/routes';

type ClinicSummaryData = {
    id: number;
    name: string;
    city: string | null;
    organization_name: string;
    plan_tier: string;
    phone_landline: string | null;
    ai_virtual_phone: string | null;
    ai_settings: {
        provider?: string;
        voice_engine?: string;
        routing_mode?: string;
        privacy_notice_enabled?: boolean;
    } | null;
    recording_retention_days: number;
    team_count: number;
};

type TeamMember = {
    id: number;
    user_id: number;
    name: string;
    email: string;
    role: string;
    role_label: string;
    color_hex: string;
    default_workspace: string;
};

type AuditLogItem = {
    id: number;
    action: string;
    user_name: string;
    metadata: Record<string, unknown> | null;
    created_at: string;
};

type DashboardProps = {
    clinicSummary: ClinicSummaryData;
    team: TeamMember[];
    recentAuditLogs: AuditLogItem[];
};

export default function Dashboard({
    clinicSummary,
    team,
    recentAuditLogs,
}: DashboardProps) {
    const aiProvider = clinicSummary.ai_settings?.provider ?? 'retell';
    const aiVoice = clinicSummary.ai_settings?.voice_engine ?? 'elevenlabs_it';

    return (
        <>
            <Head title={`Dashboard · ${clinicSummary.name}`} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <div className="flex items-center gap-2">
                            <h1 className="text-2xl font-semibold tracking-tight">
                                {clinicSummary.name}
                            </h1>
                            <Badge variant="secondary" className="uppercase">
                                {clinicSummary.plan_tier}
                            </Badge>
                        </div>
                        <p className="text-sm text-muted-foreground">
                            {clinicSummary.organization_name}
                            {clinicSummary.city
                                ? ` · ${clinicSummary.city}`
                                : ''}
                        </p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Button asChild>
                            <Link href="/agenda">Apri Agenda Live</Link>
                        </Button>
                        <Button asChild variant="outline">
                            <Link href="/doctor">
                                <Stethoscope className="mr-2 size-4" />
                                Apri App Dottore (PWA)
                            </Link>
                        </Button>
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">
                                Team Sede
                            </CardTitle>
                            <Users className="size-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">
                                {clinicSummary.team_count}
                            </div>
                            <p className="text-xs text-muted-foreground">
                                Account attivi con RBAC isolato
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">
                                Assistente Vocale AI
                            </CardTitle>
                            <PhoneCall className="size-4 text-teal-600" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-base font-semibold capitalize">
                                {aiProvider} · {aiVoice}
                            </div>
                            <p className="truncate text-xs text-muted-foreground">
                                {clinicSummary.ai_virtual_phone
                                    ? `Numero AI: ${clinicSummary.ai_virtual_phone}`
                                    : 'In attesa di provisioning numero'}
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">
                                Deviazione Ibrida
                            </CardTitle>
                            <Building2 className="size-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-base font-semibold">
                                {clinicSummary.phone_landline ??
                                    'Non impostato'}
                            </div>
                            <p className="text-xs text-muted-foreground">
                                Fisso studio su occupato / fuori orario
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">
                                Compliance GDPR
                            </CardTitle>
                            <ShieldCheck className="size-4 text-emerald-600" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">
                                {clinicSummary.recording_retention_days} gg
                            </div>
                            <p className="text-xs text-muted-foreground">
                                Retention audio · Audit trail attivo
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>
                                Staff e Collaboratori della Sede
                            </CardTitle>
                            <CardDescription>
                                I dottori collaboratori accedono con un solo
                                login a tutte le sedi abilitate.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <div className="divide-y divide-border">
                                {team.map((member) => (
                                    <div
                                        key={member.id}
                                        className="flex items-center justify-between py-3 first:pt-0 last:pb-0"
                                    >
                                        <div className="flex items-center gap-3">
                                            <span
                                                className="size-3 rounded-full"
                                                style={{
                                                    backgroundColor:
                                                        member.color_hex,
                                                }}
                                            />
                                            <div>
                                                <p className="text-sm font-medium">
                                                    {member.name}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {member.email}
                                                </p>
                                            </div>
                                        </div>
                                        <Badge variant="outline">
                                            {member.role_label}
                                        </Badge>
                                    </div>
                                ))}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <div>
                                <CardTitle>Registro Audit GDPR</CardTitle>
                                <CardDescription>
                                    Ultimi eventi tracciati nella sede attiva.
                                </CardDescription>
                            </div>
                            {recentAuditLogs.length > 0 && (
                                <Button asChild size="sm" variant="ghost">
                                    <Link href="/audit-logs">Vedi tutti</Link>
                                </Button>
                            )}
                        </CardHeader>
                        <CardContent>
                            {recentAuditLogs.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Nessun evento recente visibile per il tuo
                                    ruolo in questa sede.
                                </p>
                            ) : (
                                <div className="divide-y divide-border">
                                    {recentAuditLogs.map((log) => (
                                        <div
                                            key={log.id}
                                            className="flex items-center justify-between gap-3 py-2.5 text-sm first:pt-0 last:pb-0"
                                        >
                                            <div>
                                                <p className="font-medium">
                                                    {log.user_name}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    Azione: {log.action}
                                                </p>
                                            </div>
                                            <span className="text-xs text-muted-foreground">
                                                {new Date(
                                                    log.created_at,
                                                ).toLocaleString('it-IT')}
                                            </span>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard Studio',
            href: dashboard(),
        },
    ],
};
