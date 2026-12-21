import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    ArrowUpRight,
    Building2,
    CalendarDays,
    CheckCircle2,
    Copy,
    Download,
    ExternalLink,
    FileSpreadsheet,
    FolderHeart,
    Landmark,
    Megaphone,
    Package,
    PhoneCall,
    Printer,
    QrCode,
    ShieldCheck,
    Sparkles,
    Stethoscope,
    Trash2,
    UserPlus,
    Users,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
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

type OrgClinicOption = {
    id: number;
    name: string;
    city: string | null;
};

type CreatedMemberSummary = {
    name: string;
    email: string;
    password: string | null;
    role_label: string;
    default_workspace: string;
    clinic_names: string[];
};

type PartnerNewsHighlight = {
    id: number;
    company_name: string;
    title: string;
    tagline: string;
    badge_label: string | null;
    promo_code: string | null;
    category_label: string;
};

type AppInstallQrData = {
    install_url: string;
    invite_url: string;
    install_qr_svg_url: string;
    invite_qr_svg_url: string;
};

type DashboardProps = {
    clinicSummary: ClinicSummaryData;
    team: TeamMember[];
    organizationClinics: OrgClinicOption[];
    createdMember: CreatedMemberSummary | null;
    appInstallQr: AppInstallQrData;
    latestPartnerNews: PartnerNewsHighlight[];
    recentAuditLogs: AuditLogItem[];
};

export default function Dashboard({
    clinicSummary,
    team,
    organizationClinics,
    createdMember,
    appInstallQr,
    latestPartnerNews,
    recentAuditLogs,
}: DashboardProps) {
    const { auth, tenancy } = usePage().props;
    const modules = tenancy.currentClinic?.enabled_modules ?? {};
    const permissions = tenancy.currentMembership?.permissions ?? {};
    const canManageTeam = Boolean(permissions.manage_settings);
    const facilityTypeLabel =
        tenancy.currentClinic?.facility_type_label ?? 'Studio Dentistico';
    const hasModule = (key: string) => modules[key] !== false;

    const [memberModalOpen, setMemberModalOpen] = useState(false);
    const [qrModalOpen, setQrModalOpen] = useState(false);
    const [qrMode, setQrMode] = useState<'install' | 'invite'>('invite');

    const activeQrUrl =
        qrMode === 'invite'
            ? appInstallQr.invite_url
            : appInstallQr.install_url;
    const activeQrSvgUrl =
        qrMode === 'invite'
            ? appInstallQr.invite_qr_svg_url
            : appInstallQr.install_qr_svg_url;

    const copyQrLink = () => {
        if (typeof navigator !== 'undefined' && navigator.clipboard) {
            void navigator.clipboard.writeText(activeQrUrl);
        }
        toast.success('Link QR copiato negli appunti!');
    };

    const memberForm = useForm<{
        name: string;
        email: string;
        phone: string;
        password: string;
        role: string;
        commission_rate: string;
        color_hex: string;
        clinic_ids: number[];
    }>({
        name: '',
        email: '',
        phone: '',
        password: '',
        role: 'doctor',
        commission_rate: '40',
        color_hex: '#0d9488',
        clinic_ids: [clinicSummary.id],
    });

    const toggleClinicForMember = (clinicId: number) => {
        const current = memberForm.data.clinic_ids;
        const next = current.includes(clinicId)
            ? current.filter((id) => id !== clinicId)
            : [...current, clinicId];
        memberForm.setData('clinic_ids', next);
    };

    const generateTempPassword = () => {
        const chars =
            'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!';
        let generated = 'Qc';
        for (let i = 0; i < 8; i++) {
            generated += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        memberForm.setData('password', generated);
    };

    const submitNewMember = (event: FormEvent) => {
        event.preventDefault();
        memberForm.post('/team-members', {
            preserveScroll: true,
            onSuccess: () => {
                setMemberModalOpen(false);
                memberForm.reset('name', 'email', 'phone', 'password');
                toast.success('Credenziali dottore/staff create con successo!');
            },
        });
    };

    const copyCredentials = (member: CreatedMemberSummary) => {
        const lines = [
            `Accesso QuantumClinik (${member.role_label})`,
            `URL: ${window.location.origin}/login`,
            `Email: ${member.email}`,
            ...(member.password
                ? [`Password temporanea: ${member.password}`]
                : []),
            `Sedi abilitate: ${member.clinic_names.join(', ')}`,
        ].join('\n');

        if (typeof navigator !== 'undefined' && navigator.clipboard) {
            void navigator.clipboard.writeText(lines);
        }
        toast.success('Credenziali copiate negli appunti!');
    };

    const removeMember = (membershipId: number, memberName: string) => {
        router.delete(`/team-members/${membershipId}`, {
            preserveScroll: true,
            onSuccess: () =>
                toast.success(`${memberName} rimosso da questa sede.`),
        });
    };

    const aiProvider = clinicSummary.ai_settings?.provider ?? 'retell';
    const aiVoice = clinicSummary.ai_settings?.voice_engine ?? 'elevenlabs_it';

    const quickLaunchItems = [
        ...(hasModule('agenda')
            ? [
                  {
                      title: 'Agenda Live',
                      subtitle: 'Appuntamenti & sala attesa',
                      href: '/agenda',
                      icon: CalendarDays,
                      gradient:
                          'from-teal-400/90 via-teal-500/85 to-cyan-600/90 text-white',
                  },
              ]
            : []),
        ...(hasModule('patients')
            ? [
                  {
                      title: 'Cartelle Cliniche',
                      subtitle: 'Odontogramma & anamnesi',
                      href: '/patients',
                      icon: FolderHeart,
                      gradient:
                          'from-sky-400/90 via-cyan-500/85 to-blue-600/90 text-white',
                  },
              ]
            : []),
        ...(hasModule('doctor_app')
            ? [
                  {
                      title: 'App Dottore PWA',
                      subtitle: 'Voce & visite giornaliere',
                      href: '/doctor',
                      icon: Stethoscope,
                      gradient:
                          'from-emerald-400/90 via-teal-500/85 to-emerald-700/90 text-white',
                  },
              ]
            : []),
        ...(permissions.manage_inventory && hasModule('inventory')
            ? [
                  {
                      title: 'Magazzino & Ordini',
                      subtitle: 'Scorte, lotti e riordini',
                      href: '/inventory',
                      icon: Package,
                      gradient:
                          'from-amber-400/90 via-orange-500/85 to-amber-600/90 text-white',
                  },
              ]
            : []),
        ...(hasModule('partner_news')
            ? [
                  {
                      title: 'Novità & Partner',
                      subtitle: 'Prodotti B2B & corsi ECM',
                      href: '/novita',
                      icon: Megaphone,
                      gradient:
                          'from-indigo-400/90 via-violet-500/85 to-indigo-600/90 text-white',
                  },
              ]
            : []),
        ...(permissions.manage_billing && hasModule('reconciliation')
            ? [
                  {
                      title: 'Riconciliazione',
                      subtitle: 'POS, bonifici & Stripe',
                      href: '/reconciliation',
                      icon: Landmark,
                      gradient:
                          'from-cyan-400/90 via-sky-500/85 to-teal-600/90 text-white',
                  },
              ]
            : []),
    ];

    return (
        <>
            <Head title={`Dashboard · ${clinicSummary.name}`} />
            <div className="flex flex-1 flex-col gap-5 px-2 pt-1 md:px-4">
                {/* Reference-Style Airy Page Header */}
                <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                    <div className="space-y-1">
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-3xl font-medium tracking-tight text-foreground md:text-4xl">
                                {clinicSummary.name}
                            </h1>
                            <Badge className="gap-1.5 border border-primary/30 bg-primary/10 text-primary hover:bg-primary/15">
                                <Sparkles className="size-3" />
                                {facilityTypeLabel}
                            </Badge>
                            <Badge variant="secondary" className="uppercase">
                                Piano {clinicSummary.plan_tier}
                            </Badge>
                        </div>
                        <p className="text-xs text-muted-foreground">
                            {clinicSummary.organization_name}
                            {clinicSummary.city
                                ? ` · ${clinicSummary.city}`
                                : ''}
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        {hasModule('agenda') && (
                            <Button asChild className="h-10 px-5">
                                <Link href="/agenda">
                                    <CalendarDays className="size-4" />
                                    Apri Agenda Live
                                </Link>
                            </Button>
                        )}
                        {hasModule('doctor_app') && (
                            <Button
                                asChild
                                variant="outline"
                                className="h-10 px-4"
                            >
                                <Link href="/doctor">
                                    <Stethoscope className="size-4 text-primary" />
                                    App Dottore (PWA)
                                </Link>
                            </Button>
                        )}
                        {canManageTeam && (
                            <Dialog
                                open={qrModalOpen}
                                onOpenChange={setQrModalOpen}
                            >
                                <DialogTrigger asChild>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="h-10 px-4"
                                    >
                                        <QrCode className="size-4 text-primary" />
                                        QR Code App Staff
                                    </Button>
                                </DialogTrigger>
                                <DialogContent className="sm:max-w-md">
                                    <DialogHeader>
                                        <DialogTitle className="flex items-center gap-2">
                                            <QrCode className="size-5 text-teal-600" />
                                            QR Code App · {clinicSummary.name}
                                        </DialogTitle>
                                        <DialogDescription className="text-xs">
                                            Fai inquadrare questo QR Code ai
                                            dottori e alle assistenti alla
                                            poltrona per installare l&apos;App
                                            sullo smartphone.
                                        </DialogDescription>
                                    </DialogHeader>

                                    <div className="space-y-4">
                                        <div className="grid grid-cols-2 gap-2">
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant={
                                                    qrMode === 'invite'
                                                        ? 'default'
                                                        : 'outline'
                                                }
                                                className="text-xs"
                                                onClick={() =>
                                                    setQrMode('invite')
                                                }
                                            >
                                                Invito + Installa (7 gg)
                                            </Button>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant={
                                                    qrMode === 'install'
                                                        ? 'default'
                                                        : 'outline'
                                                }
                                                className="text-xs"
                                                onClick={() =>
                                                    setQrMode('install')
                                                }
                                            >
                                                Solo Installazione App
                                            </Button>
                                        </div>

                                        <div className="flex flex-col items-center rounded-2xl border border-border bg-white p-5 text-slate-900 shadow-inner">
                                            <img
                                                src={activeQrSvgUrl}
                                                alt={`QR Code ${clinicSummary.name}`}
                                                className="size-52"
                                            />
                                            <p className="mt-2 text-center text-xs font-semibold">
                                                {clinicSummary.name}
                                            </p>
                                            <p className="mt-0.5 text-center text-[11px] text-slate-500">
                                                {qrMode === 'invite'
                                                    ? 'Inquadra per installare l’App e registrare il tuo account Dottore / ASO'
                                                    : 'Inquadra per installare l’App QuantumClinik sul telefono'}
                                            </p>
                                        </div>

                                        <div className="grid grid-cols-2 gap-2">
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                onClick={copyQrLink}
                                            >
                                                <Copy className="mr-1.5 size-3.5" />
                                                Copia Link
                                            </Button>
                                            <Button
                                                asChild
                                                size="sm"
                                                variant="outline"
                                            >
                                                <a
                                                    href={activeQrSvgUrl}
                                                    download={`qr-app-${clinicSummary.id}-${qrMode}.svg`}
                                                >
                                                    <Download className="mr-1.5 size-3.5" />
                                                    Scarica SVG
                                                </a>
                                            </Button>
                                            <Button
                                                asChild
                                                size="sm"
                                                variant="outline"
                                            >
                                                <a
                                                    href={activeQrUrl}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                >
                                                    <ExternalLink className="mr-1.5 size-3.5" />
                                                    Apri Pagina
                                                </a>
                                            </Button>
                                            <Button
                                                type="button"
                                                size="sm"
                                                className="bg-teal-600 text-white hover:bg-teal-700"
                                                onClick={() => window.print()}
                                            >
                                                <Printer className="mr-1.5 size-3.5" />
                                                Stampa QR
                                            </Button>
                                        </div>
                                    </div>
                                </DialogContent>
                            </Dialog>
                        )}
                    </div>
                </div>

                {/* Top Bento Grid (62% / 38% split matching reference architecture) */}
                <div className="grid gap-4 lg:grid-cols-12">
                    {/* Left Bento Card: 3 Operational KPIs + Hatched Timeline + Team Avatars */}
                    <Card className="justify-between gap-6 p-6 lg:col-span-7">
                        <div className="grid gap-6 sm:grid-cols-3">
                            <div>
                                <p className="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                                    <Users className="size-3.5 text-primary" />
                                    Team Sede
                                </p>
                                <p className="mt-1.5 text-3xl font-semibold tracking-tight tabular-nums">
                                    {clinicSummary.team_count}
                                </p>
                                <p className="mt-1 text-[11px] text-muted-foreground">
                                    Account attivi con RBAC isolato
                                </p>
                            </div>

                            <div>
                                <p className="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                                    <PhoneCall className="size-3.5 text-primary" />
                                    Assistente Vocale AI
                                </p>
                                <p className="mt-1.5 text-xl font-semibold tracking-tight capitalize">
                                    {aiProvider} · {aiVoice}
                                </p>
                                <p className="mt-1 truncate text-[11px] text-muted-foreground">
                                    {clinicSummary.ai_virtual_phone
                                        ? `AI: ${clinicSummary.ai_virtual_phone}`
                                        : 'Provisioning pronto'}
                                </p>
                            </div>

                            <div>
                                <p className="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                                    <ShieldCheck className="size-3.5 text-primary" />
                                    Compliance GDPR
                                </p>
                                <p className="mt-1.5 text-3xl font-semibold tracking-tight tabular-nums">
                                    {clinicSummary.recording_retention_days}
                                    <span className="ml-1 text-base font-normal text-muted-foreground">
                                        gg
                                    </span>
                                </p>
                                <p className="mt-1 text-[11px] text-muted-foreground">
                                    Retention audio · Audit attivo
                                </p>
                            </div>
                        </div>

                        {/* Hatched Progress Bar & Team Avatar Cluster */}
                        <div className="space-y-3 pt-1">
                            <div className="grid grid-cols-4 text-[11px] font-medium text-muted-foreground">
                                <span>Agenda Live</span>
                                <span>Cartelle Cliniche</span>
                                <span>Voice AI</span>
                                <span className="text-right">
                                    FatturaQuantum
                                </span>
                            </div>

                            <div className="relative flex h-2.5 w-full items-center rounded-full bg-muted/80">
                                <div className="quantum-timeline-hatch h-full w-4/5 rounded-full" />
                            </div>

                            <div className="flex flex-wrap items-center justify-between gap-3 pt-1">
                                <div className="flex items-center -space-x-2">
                                    {team.slice(0, 6).map((member) => (
                                        <span
                                            key={member.id}
                                            title={`${member.name} · ${member.role_label}`}
                                            className="inline-flex size-8 items-center justify-center rounded-full border-2 border-card text-[11px] font-semibold text-white shadow-xs"
                                            style={{
                                                backgroundColor:
                                                    member.color_hex,
                                            }}
                                        >
                                            {member.name
                                                .split(' ')
                                                .map((p) => p[0])
                                                .slice(0, 2)
                                                .join('')
                                                .toUpperCase()}
                                        </span>
                                    ))}
                                </div>

                                <span className="inline-flex items-center gap-1.5 text-xs text-muted-foreground">
                                    <Building2 className="size-3.5 text-primary" />
                                    Deviazione fisso:{' '}
                                    <strong className="font-medium text-foreground">
                                        {clinicSummary.phone_landline ??
                                            'Non impostato'}
                                    </strong>
                                </span>
                            </div>
                        </div>
                    </Card>

                    {/* Right Bento Card: Hub Operativo + 3 Signature Bento Mini-Cards */}
                    <Card className="justify-between gap-5 p-6 lg:col-span-5">
                        <div className="flex items-start justify-between gap-2">
                            <div>
                                <p className="text-xs font-medium text-muted-foreground">
                                    Hub Operativo Rapido
                                </p>
                                <p className="mt-1 text-xl font-semibold tracking-tight">
                                    {quickLaunchItems.length} moduli attivi in
                                    sede
                                </p>
                            </div>
                            <Link
                                href="/clinic-resources"
                                aria-label="Gestisci moduli sede"
                                className="quantum-circle-btn inline-flex size-9 items-center justify-center rounded-full text-foreground/80 hover:text-primary"
                            >
                                <ArrowUpRight className="size-4" />
                            </Link>
                        </div>

                        <div className="grid grid-cols-3 gap-2.5">
                            <Link
                                href="/agenda"
                                className="group flex flex-col justify-between rounded-[18px] border border-border/60 bg-background/70 p-3 transition hover:border-primary/45 hover:bg-background"
                            >
                                <div className="flex items-center justify-between">
                                    <CalendarDays className="size-4 text-primary" />
                                    <ArrowUpRight className="size-3.5 text-muted-foreground transition group-hover:text-primary" />
                                </div>
                                <div className="mt-4">
                                    <p className="text-xs font-semibold">
                                        Agenda
                                    </p>
                                    <p className="text-[11px] text-muted-foreground">
                                        Poltrone live
                                    </p>
                                </div>
                            </Link>

                            <Link
                                href="/fatturaquantum"
                                className="group flex flex-col justify-between rounded-[18px] bg-primary p-3 text-primary-foreground shadow-sm transition hover:bg-primary/92"
                            >
                                <div className="flex items-center justify-between">
                                    <FileSpreadsheet className="size-4" />
                                    <ArrowUpRight className="size-3.5 opacity-85" />
                                </div>
                                <div className="mt-4">
                                    <p className="text-xs font-semibold">
                                        Bilancio
                                    </p>
                                    <p className="text-[11px] opacity-85">
                                        FatturaQuantum
                                    </p>
                                </div>
                            </Link>

                            <Link
                                href="/patients"
                                className="group flex flex-col justify-between rounded-[18px] border border-border/60 bg-background/70 p-3 transition hover:border-primary/45 hover:bg-background"
                            >
                                <div className="flex items-center justify-between">
                                    <FolderHeart className="size-4 text-primary" />
                                    <ArrowUpRight className="size-3.5 text-muted-foreground transition group-hover:text-primary" />
                                </div>
                                <div className="mt-4">
                                    <p className="text-xs font-semibold">
                                        Pazienti
                                    </p>
                                    <p className="text-[11px] text-muted-foreground">
                                        Cartelle & ID
                                    </p>
                                </div>
                            </Link>
                        </div>

                        <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <div className="flex flex-wrap items-center gap-1.5">
                                {quickLaunchItems
                                    .filter(
                                        (tile) =>
                                            tile.href !== '/agenda' &&
                                            tile.href !== '/patients',
                                    )
                                    .slice(0, 3)
                                    .map((tile) => (
                                        <Link
                                            key={tile.href}
                                            href={tile.href}
                                            className="quantum-circle-btn inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[11px] font-medium text-foreground/85 hover:text-primary"
                                        >
                                            <tile.icon className="size-3 text-primary" />
                                            <span>{tile.title}</span>
                                        </Link>
                                    ))}
                            </div>
                        </div>
                    </Card>
                </div>

                {/* Ultime Novità & Sconti Partner distribuiti a tutti gli studi associati */}
                {latestPartnerNews.length > 0 && (
                    <Card className="border-teal-500/30">
                        <CardHeader className="flex flex-col justify-between gap-2 pb-3 sm:flex-row sm:items-center">
                            <div className="flex items-center gap-3">
                                <span className="quantum-icon-3d size-9 shrink-0 bg-gradient-to-br from-indigo-400/90 via-violet-500/85 to-teal-500/90 text-white">
                                    <Megaphone className="size-4" />
                                </span>
                                <div>
                                    <CardTitle className="text-base">
                                        Ultime Novità &amp; Sconti Riservati
                                        agli Studi
                                    </CardTitle>
                                    <CardDescription className="text-xs">
                                        Aggiornamenti e convenzioni B2B
                                        pubblicati dalle aziende partner per
                                        tutti gli studi e laboratori
                                        QuantumClinik.
                                    </CardDescription>
                                </div>
                            </div>
                            <Button
                                asChild
                                size="sm"
                                variant="outline"
                                className="shrink-0 rounded-xl text-xs"
                            >
                                <Link href="/novita">
                                    Vedi tutte le novità
                                    <ArrowUpRight className="ml-1 size-3.5" />
                                </Link>
                            </Button>
                        </CardHeader>
                        <CardContent className="grid gap-3 md:grid-cols-3">
                            {latestPartnerNews.map((item) => (
                                <Link
                                    key={item.id}
                                    href="/novita"
                                    className="quantum-card-3d group flex flex-col justify-between gap-2.5 rounded-xl border border-border/80 bg-background/55 p-3.5 transition"
                                >
                                    <div className="space-y-1.5">
                                        <div className="flex flex-wrap items-center justify-between gap-1">
                                            <Badge className="bg-teal-600/90 text-[10px] text-white hover:bg-teal-600">
                                                {item.badge_label ??
                                                    'Novità Partner'}
                                            </Badge>
                                            <span className="text-[10px] text-muted-foreground">
                                                {item.company_name}
                                            </span>
                                        </div>
                                        <p className="line-clamp-2 text-xs leading-snug font-semibold group-hover:text-teal-600 dark:group-hover:text-teal-300">
                                            {item.title}
                                        </p>
                                        <p className="line-clamp-2 text-[11px] text-muted-foreground">
                                            {item.tagline}
                                        </p>
                                    </div>
                                    <div className="flex items-center justify-between border-t border-border/60 pt-2 text-[11px]">
                                        <span className="text-muted-foreground">
                                            {item.category_label}
                                        </span>
                                        {item.promo_code && (
                                            <span className="rounded bg-teal-500/15 px-1.5 py-0.5 font-mono text-[10px] font-bold text-teal-700 dark:text-teal-300">
                                                {item.promo_code}
                                            </span>
                                        )}
                                    </div>
                                </Link>
                            ))}
                        </CardContent>
                    </Card>
                )}

                {/* Signature Deep Petrol-Charcoal Stage: Staff & Audit GDPR */}
                <section className="quantum-stage-dark rounded-[28px] p-5 text-slate-100 md:p-7">
                    <div className="grid gap-6 lg:grid-cols-12">
                        <div className="flex flex-col gap-4 lg:col-span-6">
                            <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                                <div>
                                    <h2 className="text-base font-medium text-white">
                                        Staff e Collaboratori della Sede
                                    </h2>
                                    <p className="text-xs text-slate-400">
                                        Ogni dottore accede con email e password
                                        proprie direttamente alla sua App
                                        Dottore.
                                    </p>
                                </div>

                                {canManageTeam && (
                                    <Dialog
                                        open={memberModalOpen}
                                        onOpenChange={setMemberModalOpen}
                                    >
                                        <DialogTrigger asChild>
                                            <Button
                                                size="sm"
                                                className="shrink-0"
                                            >
                                                <UserPlus className="size-4" />+
                                                Nuovo Dottore / Staff
                                            </Button>
                                        </DialogTrigger>
                                        <DialogContent className="sm:max-w-lg">
                                            <DialogHeader>
                                                <DialogTitle>
                                                    Crea Credenziali Dottore o
                                                    Staff
                                                </DialogTitle>
                                                <DialogDescription className="text-xs">
                                                    Odontoiatri e igienisti
                                                    atterrano automaticamente
                                                    nella propria App Dottore
                                                    (/doctor) appena effettuano
                                                    il login.
                                                </DialogDescription>
                                            </DialogHeader>

                                            <form
                                                onSubmit={submitNewMember}
                                                className="space-y-3.5"
                                            >
                                                <div className="grid gap-3 sm:grid-cols-2">
                                                    <div className="grid gap-1">
                                                        <Label className="text-xs">
                                                            Nome e Cognome *
                                                        </Label>
                                                        <Input
                                                            placeholder="Es. Dr. Andrea Ferretti"
                                                            value={
                                                                memberForm.data
                                                                    .name
                                                            }
                                                            onChange={(e) =>
                                                                memberForm.setData(
                                                                    'name',
                                                                    e.target
                                                                        .value,
                                                                )
                                                            }
                                                            required
                                                        />
                                                        <InputError
                                                            message={
                                                                memberForm
                                                                    .errors.name
                                                            }
                                                        />
                                                    </div>

                                                    <div className="grid gap-1">
                                                        <Label className="text-xs">
                                                            Email di Accesso *
                                                        </Label>
                                                        <Input
                                                            type="email"
                                                            placeholder="dott.ferretti@studio.it"
                                                            value={
                                                                memberForm.data
                                                                    .email
                                                            }
                                                            onChange={(e) =>
                                                                memberForm.setData(
                                                                    'email',
                                                                    e.target
                                                                        .value,
                                                                )
                                                            }
                                                            required
                                                        />
                                                        <InputError
                                                            message={
                                                                memberForm
                                                                    .errors
                                                                    .email
                                                            }
                                                        />
                                                    </div>
                                                </div>

                                                <div className="grid gap-3 sm:grid-cols-2">
                                                    <div className="grid gap-1">
                                                        <div className="flex items-center justify-between">
                                                            <Label className="text-xs">
                                                                Password
                                                                Iniziale *
                                                            </Label>
                                                            <button
                                                                type="button"
                                                                onClick={
                                                                    generateTempPassword
                                                                }
                                                                className="text-[11px] font-medium text-teal-600 hover:underline dark:text-teal-400"
                                                            >
                                                                Genera
                                                                automatica
                                                            </button>
                                                        </div>
                                                        <Input
                                                            type="text"
                                                            placeholder="Minimo 8 caratteri"
                                                            value={
                                                                memberForm.data
                                                                    .password
                                                            }
                                                            onChange={(e) =>
                                                                memberForm.setData(
                                                                    'password',
                                                                    e.target
                                                                        .value,
                                                                )
                                                            }
                                                            required
                                                        />
                                                        <InputError
                                                            message={
                                                                memberForm
                                                                    .errors
                                                                    .password
                                                            }
                                                        />
                                                    </div>

                                                    <div className="grid gap-1">
                                                        <Label className="text-xs">
                                                            Cellulare
                                                            (opzionale)
                                                        </Label>
                                                        <Input
                                                            placeholder="+39 340 1234567"
                                                            value={
                                                                memberForm.data
                                                                    .phone
                                                            }
                                                            onChange={(e) =>
                                                                memberForm.setData(
                                                                    'phone',
                                                                    e.target
                                                                        .value,
                                                                )
                                                            }
                                                        />
                                                    </div>
                                                </div>

                                                <div className="grid gap-3 sm:grid-cols-3">
                                                    <div className="grid gap-1">
                                                        <Label className="text-xs">
                                                            Ruolo *
                                                        </Label>
                                                        <select
                                                            value={
                                                                memberForm.data
                                                                    .role
                                                            }
                                                            onChange={(e) =>
                                                                memberForm.setData(
                                                                    'role',
                                                                    e.target
                                                                        .value,
                                                                )
                                                            }
                                                            className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                                                        >
                                                            <option value="doctor">
                                                                Odontoiatra
                                                            </option>
                                                            <option value="hygienist">
                                                                Igienista
                                                                Dentale
                                                            </option>
                                                            <option value="assistant">
                                                                Assistente alla
                                                                Poltrona (ASO)
                                                            </option>
                                                            <option value="reception">
                                                                Segreteria
                                                            </option>
                                                            <option value="admin">
                                                                Direttore /
                                                                Admin
                                                            </option>
                                                        </select>
                                                    </div>

                                                    <div className="grid gap-1">
                                                        <Label className="text-xs">
                                                            Provvigione (%)
                                                        </Label>
                                                        <Input
                                                            type="number"
                                                            min={0}
                                                            max={100}
                                                            step="0.5"
                                                            value={
                                                                memberForm.data
                                                                    .commission_rate
                                                            }
                                                            onChange={(e) =>
                                                                memberForm.setData(
                                                                    'commission_rate',
                                                                    e.target
                                                                        .value,
                                                                )
                                                            }
                                                            disabled={
                                                                memberForm.data
                                                                    .role !==
                                                                    'doctor' &&
                                                                memberForm.data
                                                                    .role !==
                                                                    'hygienist'
                                                            }
                                                        />
                                                    </div>

                                                    <div className="grid gap-1">
                                                        <Label className="text-xs">
                                                            Colore Agenda
                                                        </Label>
                                                        <Input
                                                            type="color"
                                                            value={
                                                                memberForm.data
                                                                    .color_hex
                                                            }
                                                            onChange={(e) =>
                                                                memberForm.setData(
                                                                    'color_hex',
                                                                    e.target
                                                                        .value,
                                                                )
                                                            }
                                                            className="h-9 p-1"
                                                        />
                                                    </div>
                                                </div>

                                                <div className="space-y-1.5">
                                                    <Label className="text-xs">
                                                        Sedi Abilitate per
                                                        questo Account *
                                                    </Label>
                                                    <div className="grid gap-1.5 sm:grid-cols-2">
                                                        {organizationClinics.map(
                                                            (c) => {
                                                                const checked =
                                                                    memberForm.data.clinic_ids.includes(
                                                                        c.id,
                                                                    );
                                                                return (
                                                                    <label
                                                                        key={
                                                                            c.id
                                                                        }
                                                                        className={`flex cursor-pointer items-center gap-2 rounded-lg border px-2.5 py-2 text-xs transition ${
                                                                            checked
                                                                                ? 'border-teal-500/60 bg-teal-500/10'
                                                                                : 'border-border'
                                                                        }`}
                                                                    >
                                                                        <input
                                                                            type="checkbox"
                                                                            checked={
                                                                                checked
                                                                            }
                                                                            onChange={() =>
                                                                                toggleClinicForMember(
                                                                                    c.id,
                                                                                )
                                                                            }
                                                                            className="size-3.5 accent-teal-600"
                                                                        />
                                                                        <span className="truncate font-medium">
                                                                            {
                                                                                c.name
                                                                            }
                                                                        </span>
                                                                    </label>
                                                                );
                                                            },
                                                        )}
                                                    </div>
                                                    <InputError
                                                        message={
                                                            memberForm.errors
                                                                .clinic_ids
                                                        }
                                                    />
                                                </div>

                                                <Button
                                                    type="submit"
                                                    disabled={
                                                        memberForm.processing
                                                    }
                                                    className="w-full bg-teal-600 text-white hover:bg-teal-700"
                                                >
                                                    Crea Account e Mostra
                                                    Credenziali
                                                </Button>
                                            </form>
                                        </DialogContent>
                                    </Dialog>
                                )}
                            </div>

                            {createdMember && (
                                <div className="rounded-2xl border border-emerald-400/40 bg-emerald-500/15 p-3.5 text-xs text-emerald-50">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <span className="flex items-center gap-1.5 font-semibold text-emerald-200">
                                            <CheckCircle2 className="size-4" />
                                            Account creato: {
                                                createdMember.name
                                            }{' '}
                                            ({createdMember.role_label})
                                        </span>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="secondary"
                                            className="h-7 px-3 text-[11px]"
                                            onClick={() =>
                                                copyCredentials(createdMember)
                                            }
                                        >
                                            <Copy className="mr-1 size-3" />
                                            Copia Credenziali
                                        </Button>
                                    </div>
                                    <div className="mt-2 space-y-0.5 text-emerald-100/85">
                                        <p>
                                            Email:{' '}
                                            <strong className="font-mono text-white">
                                                {createdMember.email}
                                            </strong>
                                            {createdMember.password && (
                                                <>
                                                    {' · '}Password:{' '}
                                                    <strong className="font-mono text-white">
                                                        {createdMember.password}
                                                    </strong>
                                                </>
                                            )}
                                        </p>
                                        <p>
                                            Sedi:{' '}
                                            {createdMember.clinic_names.join(
                                                ', ',
                                            )}{' '}
                                            {createdMember.default_workspace ===
                                                'doctor' &&
                                                '· Accesso diretto su /doctor'}
                                        </p>
                                    </div>
                                </div>
                            )}

                            <div className="flex flex-col gap-2">
                                {team.map((member) => (
                                    <div
                                        key={member.id}
                                        className="flex items-center justify-between gap-2 rounded-full border border-white/10 bg-white/[0.04] px-3.5 py-2.5 transition hover:border-white/20 hover:bg-white/[0.08]"
                                    >
                                        <div className="flex min-w-0 items-center gap-3">
                                            <span
                                                className="flex size-8 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold text-white shadow-sm"
                                                style={{
                                                    backgroundColor:
                                                        member.color_hex,
                                                }}
                                            >
                                                {member.name
                                                    .split(' ')
                                                    .map((p) => p[0])
                                                    .slice(0, 2)
                                                    .join('')
                                                    .toUpperCase()}
                                            </span>
                                            <div className="min-w-0">
                                                <p className="truncate text-sm font-medium text-white">
                                                    {member.name}
                                                </p>
                                                <p className="truncate text-xs text-slate-400">
                                                    {member.email}
                                                </p>
                                            </div>
                                        </div>
                                        <div className="flex shrink-0 items-center gap-1.5">
                                            <span className="rounded-full bg-white/12 px-2.5 py-0.5 text-[11px] font-medium text-teal-100">
                                                {member.role_label}
                                            </span>
                                            {canManageTeam &&
                                                member.user_id !==
                                                    auth.user.id && (
                                                    <Button
                                                        type="button"
                                                        size="icon"
                                                        variant="ghost"
                                                        className="size-7 text-slate-400 hover:bg-white/10 hover:text-rose-300"
                                                        title="Rimuovi da questa sede"
                                                        onClick={() =>
                                                            removeMember(
                                                                member.id,
                                                                member.name,
                                                            )
                                                        }
                                                    >
                                                        <Trash2 className="size-3.5" />
                                                    </Button>
                                                )}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>

                        {/* Right Frosted Slate-Teal Glass Detail Panel: Registro Audit GDPR */}
                        <div className="quantum-stage-glass flex flex-col justify-between gap-4 rounded-[24px] p-5 lg:col-span-6">
                            <div className="flex items-center justify-between gap-2 border-b border-white/15 pb-3.5">
                                <div>
                                    <h2 className="text-base font-medium text-white">
                                        Registro Audit GDPR
                                    </h2>
                                    <p className="text-xs text-teal-100/75">
                                        Ultimi eventi tracciati nella sede
                                        attiva.
                                    </p>
                                </div>
                                {recentAuditLogs.length > 0 && (
                                    <Link
                                        href="/audit-logs"
                                        className="inline-flex items-center gap-1 rounded-full bg-white/15 px-3.5 py-1.5 text-xs font-medium text-white transition hover:bg-white/25"
                                    >
                                        Vedi tutti
                                        <ArrowUpRight className="size-3.5" />
                                    </Link>
                                )}
                            </div>

                            {recentAuditLogs.length === 0 ? (
                                <p className="py-6 text-center text-sm text-teal-50/80">
                                    Nessun evento recente visibile per il tuo
                                    ruolo in questa sede.
                                </p>
                            ) : (
                                <div className="flex flex-col gap-2">
                                    {recentAuditLogs.map((log) => (
                                        <div
                                            key={log.id}
                                            className="flex items-center justify-between gap-3 rounded-2xl border border-white/15 bg-white/10 px-4 py-2.5 text-sm"
                                        >
                                            <div className="min-w-0">
                                                <p className="truncate font-medium text-white">
                                                    {log.user_name}
                                                </p>
                                                <p className="truncate text-xs text-teal-100/80">
                                                    Azione: {log.action}
                                                </p>
                                            </div>
                                            <span className="shrink-0 text-xs text-teal-100/80 tabular-nums">
                                                {new Date(
                                                    log.created_at,
                                                ).toLocaleString('it-IT')}
                                            </span>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                </section>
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
