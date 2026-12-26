<?php

use App\Http\Controllers\Admin\SuperAdminController;
use App\Http\Controllers\Clinical\AsoWorkspaceController;
use App\Http\Controllers\Clinical\ClinicalComplianceController;
use App\Http\Controllers\Clinical\ClinicalMediaController;
use App\Http\Controllers\Clinical\ClinicalRecordController;
use App\Http\Controllers\Clinical\PatientController;
use App\Http\Controllers\Doctor\AiScribeController;
use App\Http\Controllers\Doctor\CommissionsController;
use App\Http\Controllers\Doctor\TodayController;
use App\Http\Controllers\Doctor\VoiceCommandController;
use App\Http\Controllers\PartnerHub\PartnerNewsController;
use App\Http\Controllers\PartnerHub\PartnerSubmissionController;
use App\Http\Controllers\Patient\PatientPortalAuthController;
use App\Http\Controllers\Patient\PatientPortalController;
use App\Http\Controllers\Patient\PreVisitCheckInController;
use App\Http\Controllers\Reception\AgendaController;
use App\Http\Controllers\Reception\AppointmentController;
use App\Http\Controllers\Reception\AuditLogController;
use App\Http\Controllers\Reception\BillingController;
use App\Http\Controllers\Reception\ClinicResourcesController;
use App\Http\Controllers\Reception\CopilotController;
use App\Http\Controllers\Reception\DashboardController;
use App\Http\Controllers\Reception\DataImporterController;
use App\Http\Controllers\Reception\FatturaQuantumController;
use App\Http\Controllers\Reception\GrowthController;
use App\Http\Controllers\Reception\InventoryController;
use App\Http\Controllers\Reception\LabOrderController;
use App\Http\Controllers\Reception\MultiOptionQuoteController;
use App\Http\Controllers\Reception\ReconciliationController;
use App\Http\Controllers\Reception\SecureChatController;
use App\Http\Controllers\Reception\TeamMemberController;
use App\Http\Controllers\Reception\VoiceCallsController;
use App\Http\Controllers\Reception\WaitlistController;
use App\Http\Controllers\Tenancy\ClinicAppQrController;
use App\Http\Controllers\Tenancy\ClinicLogoController;
use App\Http\Controllers\Tenancy\ClinicOnboardingController;
use App\Http\Controllers\Tenancy\ClinicSwitchController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');
Route::get('clinics/{clinic}/logo', [ClinicLogoController::class, 'show'])->name('clinics.logo');
Route::get('installa-app/{clinic:slug}', [ClinicAppQrController::class, 'showInstallPage'])
    ->name('clinic.app-install.show');
Route::post('installa-app/{clinic:slug}/register', [ClinicAppQrController::class, 'registerFromInvite'])
    ->middleware('signed')
    ->name('clinic.app-install.register');
Route::get('partner-hub/campaigns/{campaign}/banner', [PartnerNewsController::class, 'banner'])
    ->name('partner-hub.banner');

// Portale Aziende Inserzionisti B2B (pubblico: invio novità/sponsorizzazioni in moderazione)
Route::get('partner/pubblica', [PartnerSubmissionController::class, 'create'])
    ->name('partner-hub.submit');
Route::post('partner/pubblica', [PartnerSubmissionController::class, 'store'])
    ->name('partner-hub.store');

// Portale Paziente Check-in Pre-Visita (protetto da URL firmato, nessun login richiesto)
Route::middleware('signed')->group(function (): void {
    Route::get('check-in/{patient}', [PreVisitCheckInController::class, 'show'])
        ->name('patient.checkin.show');
    Route::post('check-in/{patient}', [PreVisitCheckInController::class, 'store'])
        ->name('patient.checkin.store');
});

// App / Portale Paziente Autenticato (separato dallo staff, conforme GDPR Art. 9)
Route::prefix('portale')->group(function (): void {
    Route::get('/login', [PatientPortalAuthController::class, 'showLogin'])->name('patient.portal.login');
    Route::post('/login', [PatientPortalAuthController::class, 'login'])->name('patient.portal.login.store');
    Route::post('/logout', [PatientPortalAuthController::class, 'logout'])->name('patient.portal.logout');

    Route::middleware('patient.portal')->group(function (): void {
        Route::get('/', [PatientPortalController::class, 'index'])->name('patient.portal.home');
        Route::get('/slots', [PatientPortalController::class, 'availableSlots'])->name('patient.portal.slots');
        Route::post('/appointments', [PatientPortalController::class, 'bookAppointment'])->name('patient.portal.appointments.store');
        Route::patch('/appointments/{appointment}/reschedule', [PatientPortalController::class, 'rescheduleAppointment'])
            ->name('patient.portal.appointments.reschedule');
        Route::patch('/appointments/{appointment}/cancel', [PatientPortalController::class, 'cancelAppointment'])
            ->name('patient.portal.appointments.cancel');
        Route::post('/pay', [PatientPortalController::class, 'payOnline'])->name('patient.portal.pay');
        Route::post('/sts-opposition', [PatientPortalController::class, 'toggleStsOpposition'])
            ->name('patient.portal.sts-opposition');
        Route::get('/receipts/{payment}', [PatientPortalController::class, 'receipt'])
            ->name('patient.portal.receipt');
        Route::post('/consents/{consent}/sign', [PatientPortalController::class, 'signConsent'])
            ->name('patient.portal.consents.sign');
        Route::post('/installments/{installment}/pay', [PatientPortalController::class, 'payInstallment'])
            ->name('patient.portal.installments.pay');
        Route::get('/prescriptions/{prescription}/print', [PatientPortalController::class, 'printPrescription'])
            ->name('patient.portal.prescriptions.print');
        Route::post('/messages', [PatientPortalController::class, 'sendMessage'])
            ->name('patient.portal.messages.store');
    });
});

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('onboarding/clinic', [ClinicOnboardingController::class, 'create'])
        ->name('onboarding.clinic.create');
    Route::post('onboarding/clinic', [ClinicOnboardingController::class, 'store'])
        ->name('onboarding.clinic.store');

    Route::post('clinics/switch', ClinicSwitchController::class)
        ->name('clinics.switch');

    Route::middleware('clinic.active')->group(function (): void {
        Route::get('dashboard', DashboardController::class)->name('dashboard');

        Route::get('agenda', [AgendaController::class, 'index'])->name('reception.agenda');
        Route::get('agenda/available-slots', [AgendaController::class, 'availableSlots'])
            ->name('reception.agenda.available-slots');

        Route::middleware('clinic.permission:manage_appointments')->group(function (): void {
            Route::post('appointments', [AppointmentController::class, 'store'])
                ->name('appointments.store');
            Route::patch('appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])
                ->name('appointments.status');
            Route::patch('appointments/{appointment}/reschedule', [AppointmentController::class, 'reschedule'])
                ->name('appointments.reschedule');

            Route::post('waitlist', [WaitlistController::class, 'store'])
                ->name('waitlist.store');
            Route::patch('waitlist/{waitlistEntry}', [WaitlistController::class, 'update'])
                ->name('waitlist.update');
        });

        // Pazienti & Cartella Clinica (GDPR Audit attivo)
        Route::get('patients', [PatientController::class, 'index'])->name('clinical.patients.index');
        Route::post('patients', [PatientController::class, 'store'])->name('clinical.patients.store');
        Route::get('patients/{patient}/media/{type}', [PatientController::class, 'showMedia'])
            ->whereIn('type', ['photo', 'id_document'])
            ->name('clinical.patients.media');
        Route::post('patients/{patient}/media', [PatientController::class, 'updateMedia'])
            ->name('clinical.patients.media.store');
        Route::delete('patients/{patient}/media/{type}', [PatientController::class, 'destroyMedia'])
            ->whereIn('type', ['photo', 'id_document'])
            ->name('clinical.patients.media.destroy');

        Route::middleware('clinic.permission:view_all_patients')->group(function (): void {
            Route::get('patients/{patient}', [PatientController::class, 'show'])
                ->name('clinical.patients.show');
            Route::get('attachments/{attachment}/download', [ClinicalRecordController::class, 'downloadAttachment'])
                ->middleware('signed')
                ->name('clinical.attachments.download');
        });

        Route::middleware('clinic.permission:manage_clinical_records')->group(function (): void {
            Route::post('patients/{patient}/alerts', [ClinicalRecordController::class, 'storeAlert'])
                ->name('clinical.alerts.store');
            Route::patch('alerts/{alert}/toggle', [ClinicalRecordController::class, 'toggleAlert'])
                ->name('clinical.alerts.toggle');

            Route::post('patients/{patient}/odontogram', [ClinicalRecordController::class, 'storeOdontogramEntry'])
                ->name('clinical.odontogram.store');

            Route::post('patients/{patient}/notes', [ClinicalRecordController::class, 'storeClinicalNote'])
                ->name('clinical.notes.store');
            Route::patch('clinical-notes/{clinicalNote}/complete-handover', [ClinicalRecordController::class, 'completeHandover'])
                ->name('clinical.notes.complete-handover');

            Route::post('patients/{patient}/treatment-plans', [ClinicalRecordController::class, 'storeTreatmentPlan'])
                ->name('clinical.plans.store');
            Route::post('treatment-plans/{treatmentPlan}/items', [ClinicalRecordController::class, 'storeTreatmentPlanItem'])
                ->name('clinical.plans.items.store');
            Route::patch('treatment-plan-items/{item}/status', [ClinicalRecordController::class, 'updateTreatmentPlanItemStatus'])
                ->name('clinical.plans.items.status');

            Route::post('patients/{patient}/payments', [ClinicalRecordController::class, 'storePayment'])
                ->name('clinical.payments.store');

            Route::post('patients/{patient}/attachments', [ClinicalRecordController::class, 'storeAttachment'])
                ->name('clinical.attachments.store');
            Route::post('patients/{patient}/portal-credentials', [ClinicalRecordController::class, 'enablePortalAccess'])
                ->name('clinical.portal-credentials.store');

            // Foto Prima/Dopo & Annotazione Radiografie
            Route::post('patients/{patient}/clinical-media', [ClinicalMediaController::class, 'store'])
                ->name('clinical.media.store');
            Route::post('clinical-media/{media}/annotations', [ClinicalMediaController::class, 'saveAnnotations'])
                ->name('clinical.media.annotations');
        });

        Route::get('clinical-media/{media}', [ClinicalMediaController::class, 'show'])
            ->name('clinical.media.show');

        // Ponte Studio <-> Laboratorio Odontotecnico (MDR 2017/745 + FatturaQuantum B2B)
        Route::get('lab-orders', [LabOrderController::class, 'index'])->name('reception.lab-orders');
        Route::post('lab-orders', [LabOrderController::class, 'store'])->name('reception.lab-orders.store');
        Route::patch('lab-orders/{labOrder}/status', [LabOrderController::class, 'updateStatus'])->name('reception.lab-orders.status');
        Route::post('lab-orders/{labOrder}/mdr', [LabOrderController::class, 'issueMdrConformity'])->name('reception.lab-orders.mdr');
        Route::post('lab-orders/{labOrder}/invoice', [LabOrderController::class, 'invoiceToFatturaQuantum'])->name('reception.lab-orders.invoice');
        Route::get('lab-orders/{labOrder}/mdr-certificate', [LabOrderController::class, 'mdrCertificate'])->name('reception.lab-orders.mdr-certificate');
        Route::get('lab-orders/{labOrder}/attachment', [LabOrderController::class, 'downloadAttachment'])->name('reception.lab-orders.attachment');

        // Clinica, Consensi Digitali, Ricette, Autoclave & Sistema TS (730 XML)
        Route::get('compliance', [ClinicalComplianceController::class, 'index'])->name('clinical.compliance');
        Route::post('compliance/consents', [ClinicalComplianceController::class, 'storeConsent'])->name('clinical.compliance.consents.store');
        Route::post('compliance/consents/{consent}/sign', [ClinicalComplianceController::class, 'signConsent'])->name('clinical.compliance.consents.sign');
        Route::get('compliance/consents/{consent}/print', [ClinicalComplianceController::class, 'printConsent'])->name('clinical.compliance.consents.print');
        Route::post('compliance/prescriptions', [ClinicalComplianceController::class, 'storePrescription'])->name('clinical.compliance.prescriptions.store');
        Route::get('compliance/prescriptions/{prescription}/print', [ClinicalComplianceController::class, 'printPrescription'])->name('clinical.compliance.prescriptions.print');
        Route::post('compliance/sterilization', [ClinicalComplianceController::class, 'storeSterilizationCycle'])->name('clinical.compliance.sterilization.store');
        Route::post('compliance/implant-lots', [ClinicalComplianceController::class, 'storeImplantLot'])->name('clinical.compliance.implant-lots.store');
        Route::get('compliance/sts-xml', [ClinicalComplianceController::class, 'exportStsXml'])->name('clinical.compliance.sts-xml');

        // Fidelizzazione & Fatturato Automatico (Recall 6 mesi, Rateizzazioni, Recensioni Google)
        Route::get('growth', [GrowthController::class, 'index'])->name('reception.growth');
        Route::post('growth/recalls/scan', [GrowthController::class, 'scanRecalls'])->name('reception.growth.recalls.scan');
        Route::post('growth/recalls/{recallEntry}/send', [GrowthController::class, 'sendRecall'])->name('reception.growth.recalls.send');
        Route::post('growth/installments', [GrowthController::class, 'storeInstallmentPlan'])->name('reception.growth.installments.store');
        Route::post('growth/installments/{installment}/pay', [GrowthController::class, 'payInstallment'])->name('reception.growth.installments.pay');
        Route::post('growth/reviews', [GrowthController::class, 'sendReviewRequest'])->name('reception.growth.reviews.store');
        Route::post('growth/reviews/{reviewRequest}/feedback', [GrowthController::class, 'recordReviewFeedback'])->name('reception.growth.reviews.feedback');
        Route::post('growth/google-url', [GrowthController::class, 'updateGoogleUrl'])->name('reception.growth.google-url');

        // Modalità Assistente alla Poltrona (ASO)
        Route::get('aso', [AsoWorkspaceController::class, 'index'])->name('clinical.aso');
        Route::post('aso/checklists/{appointment}', [AsoWorkspaceController::class, 'updateChecklist'])->name('clinical.aso.checklist');
        Route::post('aso/consume-stock', [AsoWorkspaceController::class, 'consumeStock'])->name('clinical.aso.consume-stock');

        // Preventivatore Multi-Opzione alla Poltrona (Base / Consigliato / Premium)
        Route::get('quotes', [MultiOptionQuoteController::class, 'index'])->name('reception.quotes');
        Route::post('quotes', [MultiOptionQuoteController::class, 'store'])->name('reception.quotes.store');
        Route::post('quotes/{quote}/accept', [MultiOptionQuoteController::class, 'accept'])->name('reception.quotes.accept');

        // Copilota AI Controllo di Gestione per il Titolare
        Route::get('copilot', CopilotController::class)->name('reception.copilot');

        // Importatore Guidato CSV da Vecchi Gestionali (OrisDent, XDent, AlfaDocs)
        Route::get('importer', [DataImporterController::class, 'index'])->name('reception.importer');
        Route::post('importer/run', [DataImporterController::class, 'import'])->name('reception.importer.run');
        Route::get('importer/sample/{type}', [DataImporterController::class, 'downloadSample'])->name('reception.importer.sample');

        // Chat Interna GDPR Cifrata Studio <-> Laboratorio & Studio <-> Pazienti
        Route::get('messages', [SecureChatController::class, 'index'])->name('reception.messages');
        Route::post('messages', [SecureChatController::class, 'store'])->name('reception.messages.store');
        Route::get('messages/{message}/attachment', [SecureChatController::class, 'attachment'])->name('reception.messages.attachment');

        Route::middleware('clinic.permission:manage_inventory')->group(function (): void {
            Route::get('inventory', [InventoryController::class, 'index'])->name('reception.inventory');
            Route::post('inventory/suppliers', [InventoryController::class, 'storeSupplier'])->name('reception.inventory.suppliers.store');
            Route::post('inventory/items', [InventoryController::class, 'storeItem'])->name('reception.inventory.items.store');
            Route::post('inventory/items/{inventoryItem}/adjust', [InventoryController::class, 'adjustStock'])->name('reception.inventory.items.adjust');
            Route::post('inventory/orders/reorder-low-stock', [InventoryController::class, 'reorderLowStock'])->name('reception.inventory.orders.reorder');
            Route::post('inventory/orders', [InventoryController::class, 'storePurchaseOrder'])->name('reception.inventory.orders.store');
            Route::post('inventory/orders/{purchaseOrder}/receive', [InventoryController::class, 'receivePurchaseOrder'])->name('reception.inventory.orders.receive');
        });

        Route::middleware('clinic.permission:manage_billing')->group(function (): void {
            Route::get('reconciliation', [ReconciliationController::class, 'index'])
                ->name('reception.reconciliation');
            Route::post('reconciliation/import-csv', [ReconciliationController::class, 'importCsv'])
                ->name('reception.reconciliation.import-csv');
            Route::post('reconciliation/simulate-feed', [ReconciliationController::class, 'simulateBankFeed'])
                ->name('reception.reconciliation.simulate');
            Route::post('reconciliation/auto-match', [ReconciliationController::class, 'autoMatch'])
                ->name('reception.reconciliation.auto-match');
            Route::post('reconciliation/manual-match', [ReconciliationController::class, 'manualMatch'])
                ->name('reception.reconciliation.manual-match');
            Route::post('reconciliation/banking-settings', [ReconciliationController::class, 'updateBankingSettings'])
                ->name('reception.reconciliation.settings');

            Route::get('fatturaquantum', [FatturaQuantumController::class, 'index'])
                ->name('reception.fatturaquantum');
            Route::post('fatturaquantum/sync', [FatturaQuantumController::class, 'sync'])
                ->name('reception.fatturaquantum.sync');
            Route::post('fatturaquantum/invoices', [FatturaQuantumController::class, 'storeB2BInvoice'])
                ->name('reception.fatturaquantum.invoices.store');
            Route::post('fatturaquantum/settings', [FatturaQuantumController::class, 'updateSettings'])
                ->name('reception.fatturaquantum.settings');
        });

        Route::middleware('clinic.permission:manage_settings')->group(function (): void {
            Route::get('clinic-resources', [ClinicResourcesController::class, 'index'])
                ->name('reception.resources');
            Route::post('clinic-resources/logo', [ClinicLogoController::class, 'store'])
                ->name('reception.resources.logo.store');
            Route::delete('clinic-resources/logo', [ClinicLogoController::class, 'destroy'])
                ->name('reception.resources.logo.destroy');
            Route::post('clinic-resources/chairs', [ClinicResourcesController::class, 'storeChair'])
                ->name('reception.resources.chairs.store');
            Route::post('clinic-resources/services', [ClinicResourcesController::class, 'storeService'])
                ->name('reception.resources.services.store');
            Route::post('clinic-resources/modules', [ClinicResourcesController::class, 'updateModules'])
                ->name('reception.resources.modules.update');
            Route::post('team-members', [TeamMemberController::class, 'store'])
                ->name('reception.team-members.store');
            Route::delete('team-members/{membership}', [TeamMemberController::class, 'destroy'])
                ->name('reception.team-members.destroy');
            Route::get('clinics/app-qr/{mode}', [ClinicAppQrController::class, 'qrSvg'])
                ->whereIn('mode', ['install', 'invite'])
                ->name('reception.clinic.app-qr');
        });

        Route::get('doctor', TodayController::class)->name('doctor.today');
        Route::get('doctor/commissions', CommissionsController::class)->name('doctor.commissions');
        Route::middleware('clinic.permission:manage_clinical_records')->group(function (): void {
            Route::get('doctor/scribe', [AiScribeController::class, 'index'])->name('doctor.scribe');
            Route::post('doctor/scribe/preview', [AiScribeController::class, 'preview'])->name('doctor.scribe.preview');
            Route::post('doctor/scribe', [AiScribeController::class, 'store'])->name('doctor.scribe.store');
            Route::post('doctor/voice-command', [VoiceCommandController::class, 'execute'])->name('doctor.voice-command');
            Route::post('doctor/watch-token', [VoiceCommandController::class, 'createWatchToken'])->name('doctor.watch-token');
        });

        Route::middleware('clinic.permission:view_voice_calls')->group(function (): void {
            Route::get('voice-calls', [VoiceCallsController::class, 'index'])->name('reception.voice-calls');
            Route::post('voice-calls/simulate', [VoiceCallsController::class, 'simulate'])->name('reception.voice-calls.simulate');
            Route::patch('voice-calls/{voiceCall}/resolve-callback', [VoiceCallsController::class, 'resolveCallback'])
                ->name('reception.voice-calls.resolve-callback');
        });

        Route::middleware('clinic.permission:manage_billing')->group(function (): void {
            Route::get('billing', [BillingController::class, 'index'])->name('reception.billing');
            Route::post('billing/plan', [BillingController::class, 'changePlan'])->name('reception.billing.plan');
        });

        Route::get('novita', [PartnerNewsController::class, 'index'])
            ->name('partner-hub.news');
        Route::post('novita/{campaign}/click', [PartnerNewsController::class, 'recordClick'])
            ->name('partner-hub.click');
        Route::post('novita/{campaign}/lead', [PartnerNewsController::class, 'storeLead'])
            ->name('partner-hub.lead');
        Route::post('novita/{campaign}/add-to-inventory', [PartnerNewsController::class, 'importToInventory'])
            ->middleware('clinic.permission:manage_inventory')
            ->name('partner-hub.add-to-inventory');

        Route::get('audit-logs', AuditLogController::class)
            ->middleware('clinic.permission:view_audit_logs')
            ->name('reception.audit-logs');
    });

    Route::middleware('super.admin')->group(function (): void {
        Route::get('admin', SuperAdminController::class)->name('admin.overview');
        Route::post('admin/platform-settings', [SuperAdminController::class, 'updatePlatformSettings'])
            ->name('admin.platform-settings.update');
        Route::patch('admin/partner-campaigns/{campaign}/review', [SuperAdminController::class, 'reviewPartnerCampaign'])
            ->name('admin.partner-campaigns.review');
        Route::patch('admin/partner-campaigns/{campaign}/confirm-payment', [SuperAdminController::class, 'confirmPartnerPayment'])
            ->name('admin.partner-campaigns.confirm-payment');
        Route::patch('admin/clinics/{clinic}/modules', [SuperAdminController::class, 'updateClinicModules'])
            ->name('admin.clinics.modules.update');
    });
});

require __DIR__.'/settings.php';
