<?php

namespace App\Domain\Clinical\Services;

use App\Domain\Clinical\Models\ClinicalNote;
use App\Domain\Clinical\Models\OdontogramEntry;
use App\Domain\Clinical\Models\Patient;
use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Services\AuditLogger;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class DoctorVoiceCommandService
{
    /** @var array<string, array{condition: string, label: string, patterns: list<string>}> */
    private const CONDITION_MAP = [
        'filling' => [
            'condition' => 'filling',
            'label' => 'Otturazione',
            'patterns' => ['otturazion\w*', 'composito', 'ricostruzion\w*'],
        ],
        'caries' => [
            'condition' => 'caries',
            'label' => 'Carie',
            'patterns' => ['cari[ea]', 'lesion\w*\s+carios\w*'],
        ],
        'crown' => [
            'condition' => 'crown',
            'label' => 'Corona',
            'patterns' => ['coron\w*', 'capsul\w*', 'zirconia'],
        ],
        'implant' => [
            'condition' => 'implant',
            'label' => 'Impianto',
            'patterns' => ['impiant\w*'],
        ],
        'missing' => [
            'condition' => 'missing',
            'label' => 'Estrazione / Mancante',
            'patterns' => ['estrazion\w*', 'estratt\w*', 'mancant\w*', 'avulsion\w*'],
        ],
        'endodontics' => [
            'condition' => 'endodontics',
            'label' => 'Endodonzia / Devitalizzazione',
            'patterns' => ['devitalizz\w*', 'endodonzi\w*', 'cura\s+canalare'],
        ],
        'planned' => [
            'condition' => 'planned',
            'label' => 'In Piano',
            'patterns' => ['in\s+piano', 'da\s+trattare', 'pianific\w*'],
        ],
        'healthy' => [
            'condition' => 'healthy',
            'label' => 'Sano',
            'patterns' => ['\bsano\b', '\bintegr[oa]\b'],
        ],
    ];

    public function __construct(
        private readonly AiScribeService $scribeService,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Interpreta ed esegue un comando vocale clinico "Ehi QuantumClinik, ..." da telefono PWA o Smartwatch.
     *
     * @return array<string, mixed>
     */
    public function handle(
        Clinic $clinic,
        User $doctor,
        string $rawCommand,
        ?int $patientIdOverride = null,
        bool $dryRun = false,
        string $device = 'pwa',
    ): array {
        $cleaned = $this->stripWakeWord($rawCommand);
        $conditionMatch = $this->detectCondition($cleaned);
        $toothFdi = $this->detectToothFdi($cleaned);
        $surface = $this->detectSurface($cleaned);
        $extractedName = $this->extractPatientName($cleaned);

        $matches = $this->resolvePatients($clinic, $patientIdOverride, $extractedName);

        if ($matches->isEmpty()) {
            $searchLabel = $extractedName ?? 'non specificato';

            return [
                'status' => 'patient_not_found',
                'parsed' => [
                    'cleaned_command' => $cleaned,
                    'patient_query' => $extractedName,
                    'condition' => $conditionMatch['condition'] ?? null,
                    'condition_label' => $conditionMatch['label'] ?? null,
                    'tooth_fdi' => $toothFdi,
                    'surface' => $surface,
                ],
                'spoken_response' => "Non ho trovato nessun paziente chiamato {$searchLabel} nella sede {$clinic->name}. Puoi ripetere nome e cognome?",
            ];
        }

        if ($matches->count() > 1) {
            return [
                'status' => 'ambiguous',
                'parsed' => [
                    'cleaned_command' => $cleaned,
                    'patient_query' => $extractedName,
                    'condition' => $conditionMatch['condition'] ?? null,
                    'condition_label' => $conditionMatch['label'] ?? null,
                    'tooth_fdi' => $toothFdi,
                    'surface' => $surface,
                ],
                'candidates' => $matches->map(static fn (Patient $p): array => [
                    'id' => $p->id,
                    'full_name' => $p->full_name,
                    'birth_date' => $p->birth_date?->format('d/m/Y'),
                    'phone' => $p->phone,
                ])->values()->all(),
                'spoken_response' => "Ho trovato {$matches->count()} pazienti per {$extractedName}. Seleziona quello corretto prima di salvare.",
            ];
        }

        /** @var Patient $patient */
        $patient = $matches->first();
        $scribeResult = $this->scribeService->structureDictation($cleaned);

        if ($dryRun) {
            return [
                'status' => 'preview',
                'patient' => [
                    'id' => $patient->id,
                    'full_name' => $patient->full_name,
                    'chart_url' => route('clinical.patients.show', $patient),
                ],
                'parsed' => [
                    'cleaned_command' => $cleaned,
                    'condition' => $conditionMatch['condition'] ?? null,
                    'condition_label' => $conditionMatch['label'] ?? null,
                    'tooth_fdi' => $toothFdi,
                    'surface' => $surface,
                    'handover_task' => $scribeResult['handover_task'],
                ],
                'spoken_response' => $this->buildSpokenResponse($patient, $conditionMatch, $toothFdi, true),
            ];
        }

        $odontogramEntry = null;
        $clinicalNote = null;

        DB::transaction(function () use (
            $clinic,
            $doctor,
            $patient,
            $rawCommand,
            $cleaned,
            $conditionMatch,
            $toothFdi,
            $surface,
            $scribeResult,
            $device,
            &$odontogramEntry,
            &$clinicalNote,
        ): void {
            if ($conditionMatch !== null && $toothFdi !== null) {
                $odontogramEntry = OdontogramEntry::query()->create([
                    'clinic_id' => $clinic->id,
                    'patient_id' => $patient->id,
                    'tooth_fdi' => $toothFdi,
                    'surface' => $surface,
                    'condition' => $conditionMatch['condition'],
                    'notes' => "Registrato via comando vocale ({$device}): {$cleaned}",
                    'recorded_by' => $doctor->id,
                    'recorded_at' => now(),
                ]);
            }

            $summaryLines = [
                "• Comando vocale QuantumClinik ({$device}): {$cleaned}",
            ];
            if ($conditionMatch !== null && $toothFdi !== null) {
                $summaryLines[] = "• Odontogramma aggiornato: {$conditionMatch['label']} su elemento FDI #{$toothFdi} (superficie {$surface})";
            }
            if ($scribeResult['handover_task'] !== null) {
                $summaryLines[] = "• Consegna segreteria: {$scribeResult['handover_task']}";
            }

            $clinicalNote = ClinicalNote::query()->create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'body' => implode("\n", $summaryLines),
                'ai_transcript' => $rawCommand,
                'handover_task_text' => $scribeResult['handover_task'],
            ]);
        });

        $this->auditLogger->record(
            action: 'doctor_voice_command_executed',
            auditable: $clinicalNote,
            metadata: [
                'patient_id' => $patient->id,
                'device' => $device,
                'tooth_fdi' => $toothFdi,
                'condition' => $conditionMatch['condition'] ?? null,
                'odontogram_entry_id' => $odontogramEntry?->id,
            ],
            user: $doctor,
            clinicId: $clinic->id,
        );

        return [
            'status' => 'executed',
            'patient' => [
                'id' => $patient->id,
                'full_name' => $patient->full_name,
                'chart_url' => route('clinical.patients.show', $patient),
            ],
            'parsed' => [
                'cleaned_command' => $cleaned,
                'condition' => $conditionMatch['condition'] ?? null,
                'condition_label' => $conditionMatch['label'] ?? null,
                'tooth_fdi' => $toothFdi,
                'surface' => $surface,
                'handover_task' => $scribeResult['handover_task'],
            ],
            'odontogram_entry_id' => $odontogramEntry?->id,
            'clinical_note_id' => $clinicalNote?->id,
            'spoken_response' => $this->buildSpokenResponse($patient, $conditionMatch, $toothFdi, false),
        ];
    }

    private function stripWakeWord(string $raw): string
    {
        $stripped = preg_replace(
            '/^\s*(?:ehi|hey|ok|okay|ciao|salve)?\s*quantum\s*(?:clini[ck]|klini[ck])?[\s,:\-!]*/iu',
            '',
            trim($raw),
        );

        return trim(is_string($stripped) && $stripped !== '' ? $stripped : $raw);
    }

    /**
     * @return array{condition: string, label: string}|null
     */
    private function detectCondition(string $text): ?array
    {
        foreach (self::CONDITION_MAP as $entry) {
            foreach ($entry['patterns'] as $pattern) {
                if (preg_match('/'.$pattern.'/iu', $text) === 1) {
                    return [
                        'condition' => $entry['condition'],
                        'label' => $entry['label'],
                    ];
                }
            }
        }

        return null;
    }

    private function detectToothFdi(string $text): ?string
    {
        if (preg_match('/(?:dente|elemento|numero|n\.|#)\s*([1-4][1-8]|[5-8][1-5])\b/iu', $text, $m) === 1) {
            return $m[1];
        }

        if (preg_match('/\bsul\s+([1-4][1-8]|[5-8][1-5])\b/iu', $text, $m) === 1) {
            return $m[1];
        }

        // Evita di catturare "14 giorni" o "30 minuti"
        $withoutDurations = preg_replace('/\b\d+\s*(?:giorn\w*|minut\w*|settiman\w*|mes\w*|or[ea])\b/iu', '', $text) ?? $text;
        if (preg_match('/\b([1-4][1-8]|[5-8][1-5])\b/', $withoutDurations, $m) === 1) {
            return $m[1];
        }

        return null;
    }

    private function detectSurface(string $text): string
    {
        return match (true) {
            preg_match('/\bocclusal\w*\b/iu', $text) === 1 => 'O',
            preg_match('/\bmesial\w*\b/iu', $text) === 1 => 'M',
            preg_match('/\bdistal\w*\b/iu', $text) === 1 => 'D',
            preg_match('/\bvestibolar\w*\b/iu', $text) === 1 => 'V',
            preg_match('/\b(?:lingual\w*|palatal\w*)\b/iu', $text) === 1 => 'L',
            preg_match('/\bradic\w*\b/iu', $text) === 1 => 'root',
            default => 'whole',
        };
    }

    private function extractPatientName(string $text): ?string
    {
        $patterns = [
            '/cartella\s+(?:clinica\s+)?di\s+([A-Za-zÀ-ÖØ-öø-ÿ]+(?:\s+[A-Za-zÀ-ÖØ-öø-ÿ]+)?)/iu',
            '/paziente\s+([A-Za-zÀ-ÖØ-öø-ÿ]+(?:\s+[A-Za-zÀ-ÖØ-öø-ÿ]+)?)/iu',
            '/(?:\bdi|\bper)\s+([A-Za-zÀ-ÖØ-öø-ÿ]+(?:\s+[A-Za-zÀ-ÖØ-öø-ÿ]+)?)/iu',
        ];

        $stopWords = ['dente', 'elemento', 'numero', 'oggi', 'domani', 'sul', 'su', 'con', 'per', 'che', 'nota', 'controllo'];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches) === 1) {
                $parts = preg_split('/\s+/', trim($matches[1])) ?: [];
                $filtered = [];

                foreach ($parts as $part) {
                    if (in_array(mb_strtolower($part), $stopWords, true)) {
                        break;
                    }
                    $filtered[] = $part;
                }

                if ($filtered !== []) {
                    return implode(' ', $filtered);
                }
            }
        }

        return null;
    }

    /**
     * @return Collection<int, Patient>
     */
    private function resolvePatients(Clinic $clinic, ?int $patientIdOverride, ?string $nameQuery): Collection
    {
        if ($patientIdOverride !== null) {
            return Patient::query()
                ->forClinic($clinic)
                ->whereKey($patientIdOverride)
                ->get();
        }

        if ($nameQuery === null || trim($nameQuery) === '') {
            return collect();
        }

        $tokens = array_values(array_filter(preg_split('/\s+/', mb_strtolower(trim($nameQuery))) ?: []));

        $allPatients = Patient::query()
            ->forClinic($clinic)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        // 1. Match esatto su nome + cognome o solo nome/cognome
        $exact = $allPatients->filter(static function (Patient $patient) use ($tokens): bool {
            $first = mb_strtolower($patient->first_name);
            $last = mb_strtolower($patient->last_name);
            $full = trim($first.' '.$last);

            if (count($tokens) === 1) {
                return $first === $tokens[0] || $last === $tokens[0];
            }

            return $full === implode(' ', $tokens)
                || ($first === $tokens[0] && str_starts_with($last, $tokens[1]));
        })->values();

        if ($exact->isNotEmpty()) {
            return $exact;
        }

        // 2. Fallback match parziale
        return $allPatients->filter(static function (Patient $patient) use ($tokens): bool {
            $full = mb_strtolower($patient->first_name.' '.$patient->last_name);

            foreach ($tokens as $token) {
                if (! str_contains($full, $token)) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    /**
     * @param  array{condition: string, label: string}|null  $conditionMatch
     */
    private function buildSpokenResponse(
        Patient $patient,
        ?array $conditionMatch,
        ?string $toothFdi,
        bool $isPreview,
    ): string {
        $verb = $isPreview ? 'Pronto a registrare' : 'Fatto! Ho registrato';

        if ($conditionMatch !== null && $toothFdi !== null) {
            return "{$verb} {$conditionMatch['label']} sul dente {$toothFdi} nella cartella clinica di {$patient->full_name}.";
        }

        return "{$verb} la nota vocale nella cartella clinica di {$patient->full_name}.";
    }
}
