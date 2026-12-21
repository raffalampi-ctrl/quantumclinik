<?php

namespace App\Domain\Tenancy\Enums;

enum ClinicRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Reception = 'reception';
    case Assistant = 'assistant';
    case Doctor = 'doctor';
    case Hygienist = 'hygienist';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Titolare',
            self::Admin => 'Direttore / Admin',
            self::Reception => 'Segreteria',
            self::Assistant => 'Assistente alla Poltrona (ASO)',
            self::Doctor => 'Odontoiatra',
            self::Hygienist => 'Igienista',
        };
    }

    public function isClinical(): bool
    {
        return match ($this) {
            self::Owner, self::Doctor, self::Hygienist => true,
            self::Admin, self::Reception, self::Assistant => false,
        };
    }

    public function canManageClinic(): bool
    {
        return match ($this) {
            self::Owner, self::Admin => true,
            self::Reception, self::Assistant, self::Doctor, self::Hygienist => false,
        };
    }

    public function defaultWorkspace(): string
    {
        return match ($this) {
            self::Doctor, self::Hygienist => 'doctor',
            self::Owner, self::Admin, self::Reception, self::Assistant => 'reception',
        };
    }

    /**
     * @return array<string, bool>
     */
    public function defaultPermissions(): array
    {
        return match ($this) {
            self::Owner => [
                ClinicPermission::ViewAllSchedules->value => true,
                ClinicPermission::ViewAllPatients->value => true,
                ClinicPermission::ManageAppointments->value => true,
                ClinicPermission::ManageClinicalRecords->value => true,
                ClinicPermission::ManageSettings->value => true,
                ClinicPermission::ViewVoiceCalls->value => true,
                ClinicPermission::ViewAuditLogs->value => true,
                ClinicPermission::ManageBilling->value => true,
                ClinicPermission::ManageInventory->value => true,
            ],
            self::Admin => [
                ClinicPermission::ViewAllSchedules->value => true,
                ClinicPermission::ViewAllPatients->value => true,
                ClinicPermission::ManageAppointments->value => true,
                ClinicPermission::ManageClinicalRecords->value => false,
                ClinicPermission::ManageSettings->value => true,
                ClinicPermission::ViewVoiceCalls->value => true,
                ClinicPermission::ViewAuditLogs->value => true,
                ClinicPermission::ManageBilling->value => false,
                ClinicPermission::ManageInventory->value => true,
            ],
            self::Reception => [
                ClinicPermission::ViewAllSchedules->value => true,
                ClinicPermission::ViewAllPatients->value => false,
                ClinicPermission::ManageAppointments->value => true,
                ClinicPermission::ManageClinicalRecords->value => false,
                ClinicPermission::ManageSettings->value => false,
                ClinicPermission::ViewVoiceCalls->value => true,
                ClinicPermission::ViewAuditLogs->value => false,
                ClinicPermission::ManageBilling->value => false,
                ClinicPermission::ManageInventory->value => true,
            ],
            self::Assistant => [
                ClinicPermission::ViewAllSchedules->value => true,
                ClinicPermission::ViewAllPatients->value => true,
                ClinicPermission::ManageAppointments->value => true,
                ClinicPermission::ManageClinicalRecords->value => false,
                ClinicPermission::ManageSettings->value => false,
                ClinicPermission::ViewVoiceCalls->value => false,
                ClinicPermission::ViewAuditLogs->value => false,
                ClinicPermission::ManageBilling->value => false,
                ClinicPermission::ManageInventory->value => true,
            ],
            self::Doctor, self::Hygienist => [
                // Default per le scelte del blueprint: il dottore vede solo la propria agenda,
                // ma accede alla cartella clinica condivisa dello studio (con audit log).
                ClinicPermission::ViewAllSchedules->value => false,
                ClinicPermission::ViewAllPatients->value => true,
                ClinicPermission::ManageAppointments->value => true,
                ClinicPermission::ManageClinicalRecords->value => true,
                ClinicPermission::ManageSettings->value => false,
                ClinicPermission::ViewVoiceCalls->value => false,
                ClinicPermission::ViewAuditLogs->value => false,
                ClinicPermission::ManageBilling->value => false,
                ClinicPermission::ManageInventory->value => true,
            ],
        };
    }
}
