import { Head } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { dashboard } from '@/routes';

type AuditEntry = {
    id: number;
    action: string;
    auditable_type: string | null;
    auditable_id: number | null;
    user_name: string;
    user_email: string | null;
    ip_address: string | null;
    metadata: Record<string, unknown> | null;
    created_at: string;
};

type AuditLogsProps = {
    logs: AuditEntry[];
};

export default function AuditLogs({ logs }: AuditLogsProps) {
    return (
        <>
            <Head title="Registro Audit GDPR" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex items-center gap-2.5">
                    <ShieldCheck className="size-6 text-emerald-600" />
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Registro Audit GDPR (Art. 9)
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Log immutabile degli accessi e delle operazioni
                            nella sede corrente.
                        </p>
                    </div>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Ultimi 50 eventi</CardTitle>
                        <CardDescription>
                            Ogni record è protetto da modifica e cancellazione
                            applicativa.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        {logs.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Nessun evento registrato per questa sede.
                            </p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead>
                                        <tr className="border-b border-border text-xs text-muted-foreground">
                                            <th className="py-2 pr-4 font-medium">
                                                Data e ora
                                            </th>
                                            <th className="py-2 pr-4 font-medium">
                                                Utente
                                            </th>
                                            <th className="py-2 pr-4 font-medium">
                                                Azione
                                            </th>
                                            <th className="py-2 font-medium">
                                                IP
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-border">
                                        {logs.map((log) => (
                                            <tr key={log.id}>
                                                <td className="py-2.5 pr-4 text-xs whitespace-nowrap text-muted-foreground">
                                                    {new Date(
                                                        log.created_at,
                                                    ).toLocaleString('it-IT')}
                                                </td>
                                                <td className="py-2.5 pr-4">
                                                    <div className="font-medium">
                                                        {log.user_name}
                                                    </div>
                                                    {log.user_email && (
                                                        <div className="text-xs text-muted-foreground">
                                                            {log.user_email}
                                                        </div>
                                                    )}
                                                </td>
                                                <td className="py-2.5 pr-4">
                                                    <Badge variant="outline">
                                                        {log.action}
                                                    </Badge>
                                                </td>
                                                <td className="py-2.5 font-mono text-xs text-muted-foreground">
                                                    {log.ip_address ?? '—'}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

AuditLogs.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard Studio',
            href: dashboard(),
        },
        {
            title: 'Audit GDPR',
            href: '/audit-logs',
        },
    ],
};
