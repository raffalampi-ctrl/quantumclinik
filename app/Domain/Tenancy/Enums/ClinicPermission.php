<?php

namespace App\Domain\Tenancy\Enums;

enum ClinicPermission: string
{
    case ViewAllSchedules = 'view_all_schedules';
    case ViewAllPatients = 'view_all_patients';
    case ManageAppointments = 'manage_appointments';
    case ManageClinicalRecords = 'manage_clinical_records';
    case ManageSettings = 'manage_settings';
    case ViewVoiceCalls = 'view_voice_calls';
    case ViewAuditLogs = 'view_audit_logs';
    case ManageBilling = 'manage_billing';
    case ManageInventory = 'manage_inventory';

    public function label(): string
    {
        return match ($this) {
            self::ViewAllSchedules => 'Visualizza agenda di tutti i dottori',
            self::ViewAllPatients => 'Accesso cartelle condivise dello studio',
            self::ManageAppointments => 'Gestione appuntamenti e sala d\'attesa',
            self::ManageClinicalRecords => 'Compilazione cartelle cliniche e odontogramma',
            self::ManageSettings => 'Configurazione sede, poltrone e prestazioni',
            self::ViewVoiceCalls => 'Accesso chiamate e trascrizioni Assistente AI',
            self::ViewAuditLogs => 'Consultazione registro accessi GDPR',
            self::ManageBilling => 'Gestione piano SaaS e consumi Voice AI',
            self::ManageInventory => 'Gestione magazzino materiali e ordini fornitori',
        };
    }
}
