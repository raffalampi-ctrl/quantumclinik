<?php

namespace App\Domain\Growth\Services;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Growth\Models\ImportBatch;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Tenancy\Models\Clinic;

class LegacyDataImporterService
{
    /**
     * Importa CSV da OrisDent, XDent, AlfaDocs o Excel rilevando automaticamente separatore (; o ,) e nomi colonna italiani.
     */
    public function importCsv(
        Clinic $clinic,
        ?int $userId,
        string $sourceSystem,
        string $entityType,
        string $fileName,
        string $csvContent,
    ): ImportBatch {
        $cleaned = preg_replace('/^\xEF\xBB\xBF/', '', $csvContent) ?? $csvContent;
        $lines = array_values(array_filter(
            preg_split('/\r\n|\r|\n/', trim($cleaned)) ?: [],
            static fn (string $line): bool => trim($line) !== '',
        ));

        if (count($lines) < 2) {
            return ImportBatch::query()->create([
                'clinic_id' => $clinic->id,
                'user_id' => $userId,
                'source_system' => $sourceSystem,
                'entity_type' => $entityType,
                'file_name' => $fileName,
                'rows_total' => 0,
                'rows_imported' => 0,
                'rows_skipped' => 0,
                'summary_notes' => 'File vuoto o privo di righe dati.',
            ]);
        }

        $headerLine = $lines[0];
        $delimiter = substr_count($headerLine, ';') >= substr_count($headerLine, ',') ? ';' : ',';
        $rawHeaders = str_getcsv($headerLine, $delimiter);
        $headers = array_map(fn (?string $h): string => $this->normalizeHeader((string) $h), $rawHeaders);

        $total = 0;
        $imported = 0;
        $skipped = 0;

        for ($i = 1; $i < count($lines); $i++) {
            $cols = str_getcsv($lines[$i], $delimiter);
            $row = [];
            foreach ($headers as $idx => $key) {
                $row[$key] = trim((string) ($cols[$idx] ?? ''));
            }

            $total++;

            if ($entityType === 'services') {
                if ($this->importServiceRow($clinic, $row)) {
                    $imported++;
                } else {
                    $skipped++;
                }
            } else {
                if ($this->importPatientRow($clinic, $row)) {
                    $imported++;
                } else {
                    $skipped++;
                }
            }
        }

        return ImportBatch::query()->create([
            'clinic_id' => $clinic->id,
            'user_id' => $userId,
            'source_system' => $sourceSystem,
            'entity_type' => $entityType,
            'file_name' => $fileName,
            'rows_total' => $total,
            'rows_imported' => $imported,
            'rows_skipped' => $skipped,
            'summary_notes' => sprintf(
                'Migrazione da %s completata: %d importati, %d duplicati o incompleti saltati.',
                strtoupper($sourceSystem),
                $imported,
                $skipped,
            ),
        ]);
    }

    /**
     * @param  array<string, string>  $row
     */
    private function importPatientRow(Clinic $clinic, array $row): bool
    {
        $firstName = $this->pick($row, ['nome', 'first_name', 'name']);
        $lastName = $this->pick($row, ['cognome', 'last_name', 'surname']);

        if ($firstName === '' && $lastName === '') {
            $full = $this->pick($row, ['paziente', 'nominativo', 'full_name']);
            if ($full !== '') {
                $parts = preg_split('/\s+/', $full, 2) ?: [];
                $firstName = $parts[0] ?? '';
                $lastName = $parts[1] ?? 'Paziente';
            }
        }

        if ($firstName === '' || $lastName === '') {
            return false;
        }

        $cf = strtoupper($this->pick($row, ['codice_fiscale', 'cf', 'fiscal_code', 'codfisc']));
        $email = strtolower($this->pick($row, ['email', 'mail', 'e_mail']));
        $phone = $this->pick($row, ['telefono', 'cellulare', 'phone', 'mobile', 'tel']);
        $birthDate = $this->parseDate($this->pick($row, ['data_nascita', 'nascita', 'birth_date', 'dob']));
        $address = $this->pick($row, ['indirizzo', 'address', 'via']);

        if ($cf !== '') {
            $exists = Patient::query()
                ->withoutGlobalScope('clinic')
                ->where('clinic_id', $clinic->id)
                ->where('fiscal_code', $cf)
                ->exists();
            if ($exists) {
                return false;
            }
        }

        if ($email !== '') {
            $existsEmail = Patient::query()
                ->withoutGlobalScope('clinic')
                ->where('clinic_id', $clinic->id)
                ->where('email', $email)
                ->exists();
            if ($existsEmail) {
                return false;
            }
        }

        Patient::query()->create([
            'clinic_id' => $clinic->id,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'fiscal_code' => $cf !== '' ? $cf : null,
            'email' => $email !== '' ? $email : null,
            'phone' => $phone !== '' ? $phone : null,
            'birth_date' => $birthDate,
            'address' => $address !== '' ? $address : null,
        ]);

        return true;
    }

    /**
     * @param  array<string, string>  $row
     */
    private function importServiceRow(Clinic $clinic, array $row): bool
    {
        $name = $this->pick($row, ['nome', 'prestazione', 'descrizione', 'service', 'name']);
        if ($name === '') {
            return false;
        }

        $exists = Service::query()
            ->withoutGlobalScope('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('name', $name)
            ->exists();
        if ($exists) {
            return false;
        }

        $durationRaw = (int) preg_replace('/\D+/', '', $this->pick($row, ['durata', 'minuti', 'duration_minutes', 'duration']));
        $duration = $durationRaw >= 10 && $durationRaw <= 240 ? $durationRaw : 30;

        $priceRaw = str_replace(['€', ' ', ','], ['', '', '.'], $this->pick($row, ['prezzo', 'tariffa', 'prezzo_eur', 'price', 'importo']));
        $priceCents = is_numeric($priceRaw) ? max(0, (int) round(((float) $priceRaw) * 100)) : 8000;

        Service::query()->create([
            'clinic_id' => $clinic->id,
            'name' => $name,
            'duration_minutes' => $duration,
            'buffer_minutes' => 10,
            'default_price_cents' => $priceCents,
            'color_hex' => '#0d9488',
            'is_active' => true,
        ]);

        return true;
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<int, string>  $keys
     */
    private function pick(array $row, array $keys): string
    {
        foreach ($keys as $k) {
            if (isset($row[$k]) && $row[$k] !== '') {
                return $row[$k];
            }
        }

        return '';
    }

    private function normalizeHeader(string $header): string
    {
        $clean = strtolower(trim($header));
        $clean = str_replace([' ', '-', '.', '/'], '_', $clean);

        return preg_replace('/[^a-z0-9_]/', '', $clean) ?? $clean;
    }

    private function parseDate(string $raw): ?string
    {
        if ($raw === '') {
            return null;
        }

        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $raw, $m) === 1) {
            return "{$m[3]}-{$m[2]}-{$m[1]}";
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) === 1) {
            return $raw;
        }

        return null;
    }
}
