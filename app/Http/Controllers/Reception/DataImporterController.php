<?php

namespace App\Http\Controllers\Reception;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Growth\Models\ImportBatch;
use App\Domain\Growth\Services\LegacyDataImporterService;
use App\Domain\Scheduling\Models\Service;
use App\Domain\Tenancy\ClinicContext;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

class DataImporterController extends Controller
{
    public function index(ClinicContext $clinicContext): Response
    {
        $clinic = $clinicContext->require();

        $batches = ImportBatch::query()
            ->with('user:id,name')
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(static fn (ImportBatch $b): array => [
                'id' => $b->id,
                'source_system' => $b->source_system,
                'entity_type' => $b->entity_type,
                'file_name' => $b->file_name,
                'rows_total' => $b->rows_total,
                'rows_imported' => $b->rows_imported,
                'rows_skipped' => $b->rows_skipped,
                'summary_notes' => $b->summary_notes,
                'user_name' => $b->user !== null ? $b->user->name : 'Staff',
                'created_at' => $b->created_at?->format('Y-m-d H:i'),
            ])
            ->values();

        return Inertia::render('reception/importer', [
            'clinicName' => $clinic->name,
            'counts' => [
                'patients' => Patient::query()->count(),
                'services' => Service::query()->count(),
                'batches' => $batches->count(),
            ],
            'batches' => $batches,
        ]);
    }

    public function import(
        Request $request,
        ClinicContext $clinicContext,
        LegacyDataImporterService $importer,
    ): RedirectResponse {
        $clinic = $clinicContext->require();
        $validated = $request->validate([
            'source_system' => ['required', 'string', 'in:orisdent,xdent,alfadocs,excel_csv'],
            'entity_type' => ['required', 'string', 'in:patients,services'],
            'use_sample_demo' => ['nullable', 'boolean'],
            'csv_file' => ['nullable', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $entityType = (string) $validated['entity_type'];
        $sourceSystem = (string) $validated['source_system'];
        $useDemo = (bool) ($validated['use_sample_demo'] ?? false);

        $file = $request->file('csv_file');
        if ($file instanceof UploadedFile) {
            $content = (string) file_get_contents($file->getRealPath());
            $fileName = $file->getClientOriginalName();
        } elseif ($useDemo) {
            $content = $this->sampleCsvFor($entityType);
            $fileName = "demo_{$sourceSystem}_{$entityType}.csv";
        } else {
            return back()->withErrors(['csv_file' => 'Carica un file CSV oppure usa la migrazione demo guidata.']);
        }

        $batch = $importer->importCsv(
            clinic: $clinic,
            userId: $request->user()?->id,
            sourceSystem: $sourceSystem,
            entityType: $entityType,
            fileName: $fileName,
            csvContent: $content,
        );

        return back()->with('status', $batch->summary_notes ?? 'Importazione completata.');
    }

    public function downloadSample(string $type): HttpResponse
    {
        abort_unless(in_array($type, ['patients', 'services'], true), 404);
        $content = $this->sampleCsvFor($type);
        $filename = $type === 'patients'
            ? 'template_pazienti_orisdent_xdent.csv'
            : 'template_listino_prestazioni.csv';

        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function sampleCsvFor(string $entityType): string
    {
        if ($entityType === 'services') {
            return implode("\n", [
                'prestazione;durata;prezzo_eur',
                'Sbiancamento LED Professionale;60;350.00',
                'Otturazione Composito Estetica;45;140.00',
                'Impianto Osteointegrato Titanio;90;1100.00',
                'Visita Ortodontica + Scansione 3D;45;120.00',
            ]);
        }

        return implode("\n", [
            'nome;cognome;codice_fiscale;telefono;email;data_nascita;indirizzo',
            'Giulia;Marchetti;MRCGUL88D52F205W;+393401122334;giulia.marchetti@example.it;12/04/1988;Via Torino 18, Milano',
            'Matteo;De Luca;DLCMTT79M14F205R;+393479988776;matteo.deluca@example.it;14/08/1979;Corso Buenos Aires 42, Milano',
            'Federica;Santoro;SNTFRC93L61F205P;+393385544332;federica.santoro@example.it;21/07/1993;Via Brera 9, Milano',
        ]);
    }
}
