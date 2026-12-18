import { Head } from '@inertiajs/react';
import { Coins } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

type CommissionItem = {
    id: number;
    title: string;
    tooth_fdi: string | null;
    patient_name: string;
    price_cents: number;
    commission_cents: number;
    completed_at: string | null;
};

type CommissionsProps = {
    clinicName: string;
    commissionRate: number;
    totalRevenueCents: number;
    totalCommissionCents: number;
    items: CommissionItem[];
};

function formatEur(cents: number): string {
    return `€${(cents / 100).toFixed(2)}`;
}

export default function DoctorCommissions({
    clinicName,
    commissionRate,
    totalRevenueCents,
    totalCommissionCents,
    items,
}: CommissionsProps) {
    return (
        <>
            <Head title={`Compensi · ${clinicName}`} />
            <div className="space-y-4">
                <section className="rounded-2xl border border-teal-500/20 bg-gradient-to-br from-slate-800 to-teal-900 p-5 text-white">
                    <div className="flex items-center justify-between">
                        <div>
                            <p className="text-xs text-teal-200">
                                {clinicName}
                            </p>
                            <h1 className="mt-1 text-xl font-bold">
                                Compensi Collaboratore
                            </h1>
                        </div>
                        <Badge className="bg-white/15 text-white">
                            Aliquota {commissionRate}%
                        </Badge>
                    </div>
                    <div className="mt-4 grid grid-cols-2 gap-3">
                        <div className="rounded-xl bg-white/10 p-3">
                            <p className="text-[11px] text-teal-100">
                                Produzione Eseguita
                            </p>
                            <p className="mt-1 text-lg font-bold">
                                {formatEur(totalRevenueCents)}
                            </p>
                        </div>
                        <div className="rounded-xl bg-emerald-400/20 p-3">
                            <p className="text-[11px] text-emerald-100">
                                Compenso Maturato
                            </p>
                            <p className="mt-1 text-lg font-bold">
                                {formatEur(totalCommissionCents)}
                            </p>
                        </div>
                    </div>
                </section>

                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Coins className="size-4 text-teal-600" />
                            Prestazioni Completate ({items.length})
                        </CardTitle>
                        <CardDescription className="text-xs">
                            Calcolato automaticamente sulle voci di piano di
                            cura marcate come eseguite.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="divide-y divide-border">
                        {items.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Nessuna prestazione completata registrata finora
                                in questa sede.
                            </p>
                        ) : (
                            items.map((item) => (
                                <div
                                    key={item.id}
                                    className="flex items-center justify-between gap-3 py-3 text-sm first:pt-0 last:pb-0"
                                >
                                    <div>
                                        <p className="font-medium">
                                            {item.tooth_fdi
                                                ? `[#${item.tooth_fdi}] `
                                                : ''}
                                            {item.title}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {item.patient_name}
                                            {item.completed_at
                                                ? ` · ${new Date(item.completed_at).toLocaleDateString('it-IT')}`
                                                : ''}
                                        </p>
                                    </div>
                                    <div className="text-right">
                                        <p className="font-semibold text-emerald-600">
                                            {formatEur(item.commission_cents)}
                                        </p>
                                        <p className="text-[11px] text-muted-foreground">
                                            su {formatEur(item.price_cents)}
                                        </p>
                                    </div>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
