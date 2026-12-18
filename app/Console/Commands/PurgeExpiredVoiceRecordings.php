<?php

namespace App\Console\Commands;

use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Services\AuditLogger;
use App\Domain\VoiceAI\Models\VoiceCall;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgeExpiredVoiceRecordings extends Command
{
    protected $signature = 'quantumclinik:purge-expired-recordings';

    protected $description = 'Rimuove le registrazioni audio delle chiamate Voice AI oltre il periodo di retention GDPR configurato per sede';

    public function handle(AuditLogger $auditLogger): int
    {
        $totalPurged = 0;

        Clinic::query()
            ->where('is_active', true)
            ->chunkById(50, function ($clinics) use ($auditLogger, &$totalPurged): void {
                foreach ($clinics as $clinic) {
                    $cutoff = now()->subDays(max(1, $clinic->recording_retention_days));

                    $expiredCalls = VoiceCall::query()
                        ->forClinic($clinic)
                        ->whereNotNull('recording_path')
                        ->where('started_at', '<', $cutoff)
                        ->get();

                    if ($expiredCalls->isEmpty()) {
                        continue;
                    }

                    $purgedInClinic = 0;
                    $disk = (string) config('filesystems.default', 'local');

                    foreach ($expiredCalls as $call) {
                        $path = (string) $call->recording_path;

                        if ($path !== '' && ! str_starts_with($path, 'http://') && ! str_starts_with($path, 'https://')) {
                            Storage::disk($disk)->delete($path);
                        }

                        $call->forceFill(['recording_path' => null])->save();
                        $purgedInClinic++;
                        $totalPurged++;
                    }

                    $auditLogger->record(
                        action: 'voice_recordings_purged',
                        auditable: $clinic,
                        metadata: [
                            'purged_count' => $purgedInClinic,
                            'retention_days' => $clinic->recording_retention_days,
                        ],
                        user: null,
                        clinicId: $clinic->id,
                    );
                }
            });

        $this->info("Registrazioni audio GDPR rimosse: {$totalPurged}");

        return self::SUCCESS;
    }
}
