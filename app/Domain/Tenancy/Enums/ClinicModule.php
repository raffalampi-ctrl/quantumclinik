<?php

namespace App\Domain\Tenancy\Enums;

enum ClinicModule: string
{
    case Agenda = 'agenda';
    case Chairs = 'chairs';
    case Patients = 'patients';
    case DoctorApp = 'doctor_app';
    case VoiceAi = 'voice_ai';
    case Inventory = 'inventory';
    case Reconciliation = 'reconciliation';
    case PartnerNews = 'partner_news';
    case PatientPortal = 'patient_portal';

    public function label(): string
    {
        return match ($this) {
            self::Agenda => "Agenda & Sala d'Attesa",
            self::Chairs => 'Gestione Poltrone / Riuniti',
            self::Patients => 'Pazienti & Cartelle Cliniche',
            self::DoctorApp => 'App Dottore (PWA & Voce)',
            self::VoiceAi => 'Chiamate AI & WhatsApp',
            self::Inventory => 'Magazzino & Ordini Fornitori',
            self::Reconciliation => 'Riconciliazione & Banca',
            self::PartnerNews => 'Novità & Partner B2B',
            self::PatientPortal => 'Portale & Pagamenti Pazienti',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Agenda => 'Calendario appuntamenti o lavorazioni, sala attesa e lista d’attesa.',
            self::Chairs => 'Abbinamento prestazioni a poltrone/riuniti specifici (disattivabile per laboratori odontotecnici).',
            self::Patients => 'Anagrafica pazienti, odontogramma, anamnesi e piani di cura.',
            self::DoctorApp => 'App dedicata per singolo odontoiatra/collaboratore con comandi vocali.',
            self::VoiceAi => 'Centralino telefonico AI 24/7, trascrizioni e messaggi WhatsApp.',
            self::Inventory => 'Scorte materiali, lotti, scadenze e riordino automatico fornitori.',
            self::Reconciliation => 'Estratti conto, match POS/bonifici e incassi Stripe.',
            self::PartnerNews => 'Vetrina B2B novità materiali, tecnologie e corsi ECM riservata agli iscritti.',
            self::PatientPortal => 'Area riservata paziente per pagamenti online e ricevute 730.',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function facilityTypes(): array
    {
        return [
            'dental_clinic' => 'Studio Dentistico',
            'dental_lab' => 'Istituto / Laboratorio Odontotecnico',
            'polyambulatory' => 'Poliambulatorio Multi-Dottore',
        ];
    }

    /**
     * @return array<string, bool>
     */
    public static function defaultsForFacilityType(string $facilityType): array
    {
        return match ($facilityType) {
            'dental_lab' => [
                self::Agenda->value => true,
                self::Chairs->value => false,
                self::Patients->value => false,
                self::DoctorApp->value => false,
                self::VoiceAi->value => false,
                self::Inventory->value => true,
                self::Reconciliation->value => true,
                self::PartnerNews->value => true,
                self::PatientPortal->value => false,
            ],
            default => [
                self::Agenda->value => true,
                self::Chairs->value => true,
                self::Patients->value => true,
                self::DoctorApp->value => true,
                self::VoiceAi->value => true,
                self::Inventory->value => true,
                self::Reconciliation->value => true,
                self::PartnerNews->value => true,
                self::PatientPortal->value => true,
            ],
        };
    }

    /**
     * @return list<array{key: string, label: string, description: string}>
     */
    public static function catalog(): array
    {
        return array_map(
            static fn (self $module): array => [
                'key' => $module->value,
                'label' => $module->label(),
                'description' => $module->description(),
            ],
            self::cases(),
        );
    }
}
