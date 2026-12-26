<?php

namespace Database\Seeders;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Growth\Models\ImportBatch;
use App\Domain\Growth\Models\MultiOptionQuote;
use App\Domain\Lab\Models\LabOrder;
use App\Domain\Messaging\Models\SecureMessage;
use App\Domain\Tenancy\Models\Clinic;
use App\Models\User;
use Illuminate\Database\Seeder;

class KillerFeaturesDemoSeeder extends Seeder
{
    public function run(): void
    {
        $studio = Clinic::query()->where('facility_type', 'dental_clinic')->orderBy('id')->first();
        if (! $studio instanceof Clinic) {
            return;
        }

        $doctor = User::query()->where('email', 'dottore@quantumclinik.test')->first() ?? User::query()->first();
        $patient = Patient::query()->withoutGlobalScope('clinic')->where('clinic_id', $studio->id)->orderBy('id')->first();
        if (! $patient instanceof Patient) {
            return;
        }

        if (MultiOptionQuote::query()->withoutGlobalScope('clinic')->where('clinic_id', $studio->id)->count() === 0) {
            MultiOptionQuote::query()->create([
                'clinic_id' => $studio->id,
                'patient_id' => $patient->id,
                'doctor_id' => $doctor?->id,
                'title' => 'Riabilitazione Elemento 14 — Confronto Protesico',
                'teeth_fdi' => '14',
                'status' => 'presented',
                'selected_installments' => 6,
                'options' => [
                    [
                        'tier' => 'base',
                        'name' => 'Ponte Metallo-Ceramica',
                        'badge' => 'Opzione Base',
                        'description' => 'Soluzione funzionale affidabile con ceramica stratificata su lega nobile.',
                        'warranty_years' => 3,
                        'duration_weeks' => 3,
                        'total_cents' => 115000,
                        'items' => [['title' => 'Ponte Metallo-Ceramica 14', 'price_cents' => 115000]],
                    ],
                    [
                        'tier' => 'recommended',
                        'name' => 'Impianto Titanio + Corona Zirconia',
                        'badge' => 'Consigliato dal Dottore',
                        'description' => 'Preserva i denti sani vicini con impianto osteointegrato e corona estetica CAD/CAM.',
                        'warranty_years' => 7,
                        'duration_weeks' => 4,
                        'total_cents' => 189000,
                        'items' => [['title' => 'Impianto + Corona Zirconia 14', 'price_cents' => 189000]],
                    ],
                    [
                        'tier' => 'premium',
                        'name' => 'Impianto SLActive + Zirconia Multilayer',
                        'badge' => 'Estetica & Garanzia Top',
                        'description' => 'Guarigione accelerata, moncone personalizzato CAD/CAM e caratterizzazione estetica naturale.',
                        'warranty_years' => 10,
                        'duration_weeks' => 5,
                        'total_cents' => 245000,
                        'items' => [['title' => 'Impianto SLActive + Zirconia Top 14', 'price_cents' => 245000]],
                    ],
                ],
            ]);
        }

        if (SecureMessage::query()->where('clinic_id', $studio->id)->count() === 0) {
            $order = LabOrder::query()->where('clinic_id', $studio->id)->orderBy('id')->first();
            if ($order instanceof LabOrder) {
                SecureMessage::query()->create([
                    'clinic_id' => $studio->id,
                    'thread_type' => 'lab_order',
                    'lab_order_id' => $order->id,
                    'sender_type' => 'staff',
                    'sender_user_id' => $doctor?->id,
                    'sender_name' => $doctor !== null ? $doctor->name : 'Dottore Studio',
                    'body' => 'Ciao team CAD/CAM! Confermo colore Vita A2 con leggera traslucenza sul margine incisale per il dente 14.',
                ]);

                SecureMessage::query()->create([
                    'clinic_id' => $studio->id,
                    'thread_type' => 'lab_order',
                    'lab_order_id' => $order->id,
                    'sender_type' => 'lab',
                    'sender_name' => $order->lab_name,
                    'body' => 'Ricevuto! Fresatura zirconia completata, siamo in ceramizzazione. Dichiarazione MDR pronta per la consegna.',
                ]);
            }

            SecureMessage::query()->create([
                'clinic_id' => $studio->id,
                'thread_type' => 'patient',
                'patient_id' => $patient->id,
                'sender_type' => 'staff',
                'sender_user_id' => $doctor?->id,
                'sender_name' => $studio->name,
                'body' => "Buongiorno {$patient->first_name}, per qualsiasi dubbio post-visita può scriverci direttamente in questa chat protetta GDPR!",
            ]);
        }

        if (ImportBatch::query()->withoutGlobalScope('clinic')->where('clinic_id', $studio->id)->count() === 0) {
            ImportBatch::query()->create([
                'clinic_id' => $studio->id,
                'user_id' => $doctor?->id,
                'source_system' => 'orisdent',
                'entity_type' => 'patients',
                'file_name' => 'export_orisdent_2026.csv',
                'rows_total' => 124,
                'rows_imported' => 120,
                'rows_skipped' => 4,
                'summary_notes' => 'Migrazione iniziale da ORISDENT completata: 120 pazienti importati, 4 duplicati saltati.',
            ]);
        }
    }
}
