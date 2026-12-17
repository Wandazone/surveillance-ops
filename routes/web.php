<?php

use App\Http\Controllers\AssetController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevRoleSwitcherController;
use App\Http\Controllers\EquipmentReplacementController;
use App\Http\Controllers\EvidencePhotoController;
use App\Http\Controllers\FootageRequestController;
use App\Http\Controllers\IncidentChronologyController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\IncidentEvidenceController;
use App\Http\Controllers\IntegratedHandoverController;
use App\Http\Controllers\KanbanController;
use App\Http\Controllers\MaintenanceReportController;
use App\Http\Controllers\OperatorReadinessController;
use App\Http\Controllers\PmScheduleController;
use App\Http\Controllers\PublicAccessRequestController;
use App\Http\Controllers\RoomAccessController;
use App\Http\Controllers\ShiftHandoverController;
use App\Http\Controllers\ShiftScheduleController;
use App\Http\Controllers\ShiftTeamController;
use App\Http\Controllers\SystemIncidentReportController;
use App\Http\Controllers\TechnicianTicketController;
use App\Http\Controllers\WorkOrderController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

// Public CCTV Operator Room Access Request Portal (No SRV-OPS Account Required)
Route::prefix('public')->group(function (): void {
    Route::get('/access-request', [PublicAccessRequestController::class, 'create'])
        ->name('public.access-request.create');

    Route::post('/access-request', [PublicAccessRequestController::class, 'store'])
        ->middleware('throttle:15,1')
        ->name('public.access-request.store');

    Route::get('/access-request/track', [PublicAccessRequestController::class, 'track'])
        ->middleware('throttle:30,1')
        ->name('public.access-request.track');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::middleware('active')->group(function (): void {
        Route::post('/evidence-photos/upload', [EvidencePhotoController::class, 'upload'])
            ->name('evidence-photos.upload');

        Route::get('/dashboard', DashboardController::class)
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        Route::get('/dashboard/live-data', [DashboardController::class, 'liveData'])
            ->middleware('permission:dashboard.view')
            ->name('dashboard.live-data');

        // Kanban Work Order (Strictly Supervisor and SRV Engineer only)
        Route::get('/kanban', [KanbanController::class, 'index'])
            ->middleware('permission:kanban.view')
            ->name('kanban');

        Route::get('/kanban/work-orders', [KanbanController::class, 'data'])
            ->middleware('permission:kanban.view')
            ->name('kanban.work-orders');

        Route::match(['post', 'patch'], '/kanban/work-orders/{workOrder}/transition', [KanbanController::class, 'transition'])
            ->middleware(['permission:kanban.view', 'permission:work-orders.execute'])
            ->name('kanban.transition');

        // Incident Log
        Route::get('/incidents', [IncidentController::class, 'index'])
            ->middleware('permission:incidents.view')
            ->name('incidents.index');

        Route::get('/incidents/create', [IncidentController::class, 'create'])
            ->middleware('permission:incidents.create')
            ->name('incidents.create');

        Route::post('/incidents', [IncidentController::class, 'store'])
            ->middleware('permission:incidents.create')
            ->name('incidents.store');

        Route::get('/incidents/summary', [IncidentController::class, 'summary'])
            ->middleware('permission:incidents.view')
            ->name('incidents.summary');

        Route::get('/incidents/{incident}', [IncidentController::class, 'show'])
            ->middleware('permission:incidents.view')
            ->name('incidents.show');

        Route::patch('/incidents/{incident}/status', [IncidentController::class, 'updateStatus'])
            ->middleware('permission:incidents.update')
            ->name('incidents.update-status');

        Route::patch('/incidents/{incident}/stakeholders/{stakeholder}', [IncidentController::class, 'updateStakeholder'])
            ->middleware('permission:incidents.update')
            ->name('incidents.stakeholders.update');

        Route::post('/incidents/{incident}/stakeholders', [IncidentController::class, 'addStakeholder'])
            ->middleware('permission:incidents.update')
            ->name('incidents.stakeholders.store');

        Route::post('/incidents/{incident}/verify', [IncidentController::class, 'verify'])
            ->name('incidents.verify');

        Route::patch('/incidents/{incident}/footage', [IncidentController::class, 'updateFootage'])
            ->middleware('permission:incidents.update')
            ->name('incidents.footage.update');

        Route::post('/incidents/{incident}/escalate', [IncidentController::class, 'escalate'])
            ->middleware('permission:incidents.escalate-to-cm')
            ->name('incidents.escalate');

        // Incident Evidence Library (Zero-Upload Local/NAS Browser & Secure Media Streaming) & Chronology Timeline
        Route::scopeBindings()->group(function (): void {
            Route::get('/incidents/{incident}/evidences/browse', [IncidentEvidenceController::class, 'browse'])
                ->middleware('permission:incidents.update')
                ->name('incidents.evidences.browse');

            Route::patch('/incidents/{incident}/evidences/directory', [IncidentEvidenceController::class, 'updateDirectory'])
                ->middleware('permission:incidents.update')
                ->name('incidents.evidences.directory.update');

            Route::post('/incidents/{incident}/evidences/link', [IncidentEvidenceController::class, 'linkLocal'])
                ->middleware('permission:incidents.update')
                ->name('incidents.evidences.link');

            Route::get('/incidents/{incident}/evidences/{evidence}/stream', [IncidentEvidenceController::class, 'stream'])
                ->middleware('permission:incidents.view')
                ->name('incidents.evidences.stream');

            Route::get('/incidents/{incident}/evidences/{evidence}/snapshot', [IncidentEvidenceController::class, 'showSnapshot'])
                ->middleware('permission:incidents.view')
                ->name('incidents.evidences.snapshot.show');

            Route::post('/incidents/{incident}/evidences/{evidence}/snapshot', [IncidentEvidenceController::class, 'storeSnapshot'])
                ->middleware('permission:incidents.update')
                ->name('incidents.evidences.snapshot.store');

            Route::delete('/incidents/{incident}/evidences/{evidence}', [IncidentEvidenceController::class, 'destroy'])
                ->middleware('permission:incidents.update')
                ->name('incidents.evidences.destroy');

            Route::post('/incidents/{incident}/chronologies', [IncidentChronologyController::class, 'store'])
                ->middleware('permission:incidents.update')
                ->name('incidents.chronologies.store');

            Route::patch('/incidents/{incident}/chronologies/{chronology}', [IncidentChronologyController::class, 'update'])
                ->middleware('permission:incidents.update')
                ->name('incidents.chronologies.update');

            Route::delete('/incidents/{incident}/chronologies/{chronology}', [IncidentChronologyController::class, 'destroy'])
                ->middleware('permission:incidents.update')
                ->name('incidents.chronologies.destroy');

            Route::get('/incidents/{incident}/chronologies/export-pdf', [IncidentChronologyController::class, 'exportPdf'])
                ->middleware('permission:incidents.view')
                ->name('incidents.chronologies.export-pdf');

            Route::post('/incidents/{incident}/chronologies/send-email', [IncidentChronologyController::class, 'sendEmail'])
                ->middleware(['permission:incidents.view', 'throttle:20,1'])
                ->name('incidents.chronologies.send-email');
        });

        // Shift Team & Officer Master
        Route::get('/shift-schedules', [ShiftScheduleController::class, 'index'])
            ->middleware('permission:shifts.view')
            ->name('shift-schedules.index');

        Route::post('/shift-schedules', [ShiftScheduleController::class, 'store'])
            ->middleware('permission:shifts.manage')
            ->name('shift-schedules.store');

        Route::patch('/shift-schedules/{schedule}', [ShiftScheduleController::class, 'update'])
            ->middleware('permission:shifts.manage')
            ->name('shift-schedules.update');

        Route::get('/shift-teams', [ShiftTeamController::class, 'index'])
            ->middleware('permission:shifts.view')
            ->name('shift-teams.index');

        Route::post('/shift-teams/officers', [ShiftTeamController::class, 'storeOfficer'])
            ->middleware('permission:shifts.manage')
            ->name('shift-teams.officers.store');

        Route::patch('/shift-teams/officers/{officer}', [ShiftTeamController::class, 'updateOfficer'])
            ->middleware('permission:shifts.manage')
            ->name('shift-teams.officers.update');

        Route::patch('/shift-teams/officers/{officer}/toggle', [ShiftTeamController::class, 'toggleOfficer'])
            ->middleware('permission:shifts.manage')
            ->name('shift-teams.officers.toggle');

        // Integrated roster handovers
        Route::get('/integrated-handovers', [IntegratedHandoverController::class, 'index'])
            ->middleware('permission:shift-handovers.view')->name('integrated-handovers.index');

        // Single HandOver Shift form (team + officer + actual time in one step)
        Route::get('/integrated-handovers/create', [IntegratedHandoverController::class, 'create'])
            ->middleware('permission:shift-handovers.create')->name('integrated-handovers.create');
        Route::post('/integrated-handovers', [IntegratedHandoverController::class, 'store'])
            ->middleware('permission:shift-handovers.create')->name('integrated-handovers.store');
        Route::get('/integrated-handovers/{handover}', [IntegratedHandoverController::class, 'show'])
            ->middleware('permission:shift-handovers.view')->name('integrated-handovers.show');

        Route::post('/shift-schedules/{schedule}/integrated-handover', [IntegratedHandoverController::class, 'prepare'])
            ->middleware('permission:shift-handovers.create')->name('integrated-handovers.prepare');
        Route::patch('/integrated-handovers/{handover}/readiness', [IntegratedHandoverController::class, 'readiness'])
            ->middleware('permission:shift-handovers.submit')->name('integrated-handovers.readiness');
        Route::post('/integrated-handovers/{handover}/ready', [IntegratedHandoverController::class, 'ready'])
            ->middleware('permission:shift-handovers.submit')->name('integrated-handovers.ready');
        Route::post('/integrated-handovers/{handover}/take-over', [IntegratedHandoverController::class, 'takeOver'])
            ->middleware('permission:shift-handovers.accept')->name('integrated-handovers.take-over');

        // Supervision: correction is preferred over deletion; both are audited.
        Route::patch('/integrated-handovers/{handover}/correct', [IntegratedHandoverController::class, 'correct'])
            ->middleware('permission:shift-handovers.correct')->name('integrated-handovers.correct');
        Route::post('/integrated-handovers/{handover}/cancel', [IntegratedHandoverController::class, 'cancel'])
            ->middleware('permission:shift-handovers.delete')->name('integrated-handovers.cancel');
        Route::delete('/integrated-handovers/{handover}', [IntegratedHandoverController::class, 'destroy'])
            ->middleware('permission:shift-handovers.delete')->name('integrated-handovers.destroy');

        // Two-party Shift Handovers
        Route::get('/handovers', [ShiftHandoverController::class, 'index'])
            ->middleware('permission:shift-handovers.view')
            ->name('handovers.index');

        Route::get('/handovers/create', [ShiftHandoverController::class, 'create'])
            ->middleware('permission:shift-handovers.create')
            ->name('handovers.create');

        Route::post('/handovers', [ShiftHandoverController::class, 'store'])
            ->middleware('permission:shift-handovers.create')
            ->name('handovers.store');

        Route::get('/handovers/{handover}', [ShiftHandoverController::class, 'show'])
            ->middleware('permission:shift-handovers.view')
            ->name('handovers.show');

        Route::post('/handovers/{handover}/submit', [ShiftHandoverController::class, 'submit'])
            ->middleware('permission:shift-handovers.submit')
            ->name('handovers.submit');

        Route::post('/handovers/{handover}/accept', [ShiftHandoverController::class, 'accept'])
            ->middleware('permission:shift-handovers.accept')
            ->name('handovers.accept');

        Route::post('/handovers/{handover}/reject', [ShiftHandoverController::class, 'reject'])
            ->middleware('permission:shift-handovers.accept')
            ->name('handovers.reject');

        // Reports
        Route::get('/reports/incidents', [SystemIncidentReportController::class, 'index'])
            ->middleware('permission:incident-reports.view')
            ->name('reports.incidents');

        Route::get('/reports/incidents/export', [SystemIncidentReportController::class, 'exportCsv'])
            ->middleware('permission:incident-reports.generate')
            ->name('reports.incidents.export');

        // Operator Readiness Checks
        Route::get('/readiness-checks', [OperatorReadinessController::class, 'index'])
            ->middleware('permission:readiness-checks.view')
            ->name('readiness-checks.index');

        Route::get('/readiness-checks/create', [OperatorReadinessController::class, 'create'])
            ->middleware('permission:readiness-checks.create')
            ->name('readiness-checks.create');

        Route::post('/readiness-checks', [OperatorReadinessController::class, 'store'])
            ->middleware('permission:readiness-checks.create')
            ->name('readiness-checks.store');

        Route::get('/readiness-checks/{check}', [OperatorReadinessController::class, 'show'])
            ->middleware('permission:readiness-checks.view')
            ->name('readiness-checks.show');

        Route::post('/readiness-checks/items/{item}/verify', [OperatorReadinessController::class, 'verify'])
            ->middleware('permission:readiness-checks.verify')
            ->name('readiness-checks.verify');

        // Assets & Equipment Tracking
        Route::get('/assets', [AssetController::class, 'index'])
            ->middleware('permission:assets.view')
            ->name('assets.index');

        Route::get('/assets/create', [AssetController::class, 'create'])
            ->middleware('permission:assets.manage')
            ->name('assets.create');

        Route::post('/assets', [AssetController::class, 'store'])
            ->middleware('permission:assets.manage')
            ->name('assets.store');

        Route::get('/assets/{asset}', [AssetController::class, 'show'])
            ->middleware('permission:assets.view')
            ->name('assets.show');

        Route::get('/assets/{asset}/edit', [AssetController::class, 'edit'])
            ->middleware('permission:assets.manage')
            ->name('assets.edit');

        Route::put('/assets/{asset}', [AssetController::class, 'update'])
            ->middleware('permission:assets.manage')
            ->name('assets.update');

        Route::patch('/assets/{asset}/status', [AssetController::class, 'updateStatus'])
            ->middleware('permission:assets.manage')
            ->name('assets.update-status');

        Route::patch('/assets/{asset}/relocate', [AssetController::class, 'relocate'])
            ->middleware('permission:assets.manage')
            ->name('assets.relocate');

        // Technician Tickets & CM Ticketing Workflow
        Route::get('/technician-tickets', [TechnicianTicketController::class, 'index'])
            ->middleware('permission:technician-tickets.view')
            ->name('technician-tickets.index');

        Route::get('/technician-tickets/create', [TechnicianTicketController::class, 'create'])
            ->middleware('permission:technician-tickets.create')
            ->name('technician-tickets.create');

        Route::post('/technician-tickets', [TechnicianTicketController::class, 'store'])
            ->middleware('permission:technician-tickets.create')
            ->name('technician-tickets.store');

        Route::get('/technician-tickets/{technicianTicket}', [TechnicianTicketController::class, 'show'])
            ->middleware('permission:technician-tickets.view')
            ->name('technician-tickets.show');

        Route::get('/technician-tickets/{technicianTicket}/edit', [TechnicianTicketController::class, 'edit'])
            ->middleware('permission:technician-tickets.view')
            ->name('technician-tickets.edit');

        Route::match(['put', 'patch'], '/technician-tickets/{technicianTicket}', [TechnicianTicketController::class, 'update'])
            ->name('technician-tickets.update');

        Route::post('/technician-tickets/{technicianTicket}/start', [TechnicianTicketController::class, 'start'])
            ->middleware('permission:technician-tickets.execute')
            ->name('technician-tickets.start');

        Route::post('/technician-tickets/{technicianTicket}/pending', [TechnicianTicketController::class, 'markPending'])
            ->middleware('permission:technician-tickets.execute')
            ->name('technician-tickets.pending');

        Route::post('/technician-tickets/{technicianTicket}/resume', [TechnicianTicketController::class, 'resume'])
            ->middleware('permission:technician-tickets.execute')
            ->name('technician-tickets.resume');

        Route::post('/technician-tickets/{technicianTicket}/technical-details', [TechnicianTicketController::class, 'updateTechnical'])
            ->middleware('permission:technician-tickets.execute')
            ->name('technician-tickets.technical-details');

        Route::post('/technician-tickets/{technicianTicket}/update-technical', [TechnicianTicketController::class, 'updateTechnical'])
            ->middleware('permission:technician-tickets.execute')
            ->name('technician-tickets.update-technical');

        Route::post('/technician-tickets/{technicianTicket}/close', [TechnicianTicketController::class, 'close'])
            ->middleware('permission:technician-tickets.close')
            ->name('technician-tickets.close');

        Route::post('/technician-tickets/{technicianTicket}/verify', [TechnicianTicketController::class, 'verify'])
            ->middleware('permission:technician-tickets.close')
            ->name('technician-tickets.verify');

        Route::post('/technician-tickets/{technicianTicket}/request-revision', [TechnicianTicketController::class, 'requestRevision'])
            ->middleware('permission:technician-tickets.close')
            ->name('technician-tickets.request-revision');

        Route::post('/technician-tickets/{technicianTicket}/reopen', [TechnicianTicketController::class, 'reopen'])
            ->middleware('permission:technician-tickets.reopen')
            ->name('technician-tickets.reopen');

        Route::post('/technician-tickets/{technicianTicket}/assign', [TechnicianTicketController::class, 'assign'])
            ->middleware('permission:technician-tickets.assign')
            ->name('technician-tickets.assign');

        Route::delete('/technician-tickets/{technicianTicket}', [TechnicianTicketController::class, 'destroy'])
            ->middleware('permission:technician-tickets.delete')
            ->name('technician-tickets.destroy');

        Route::post('/technician-tickets/{id}/restore', [TechnicianTicketController::class, 'restore'])
            ->middleware('permission:technician-tickets.restore')
            ->name('technician-tickets.restore');

        Route::post('/technician-tickets/{technicianTicket}/override', [TechnicianTicketController::class, 'override'])
            ->middleware('permission:technician-tickets.manage')
            ->name('technician-tickets.override');

        Route::post('/technician-tickets/{technicianTicket}/escalate', [TechnicianTicketController::class, 'escalate'])
            ->middleware('permission:work-orders.create')
            ->name('technician-tickets.escalate');

        // PM Schedules
        Route::get('/pm-schedules', [PmScheduleController::class, 'index'])
            ->middleware('permission:pm-schedules.view')
            ->name('pm-schedules.index');

        Route::get('/pm-schedules/create', [PmScheduleController::class, 'create'])
            ->middleware('permission:pm-schedules.manage')
            ->name('pm-schedules.create');

        Route::post('/pm-schedules', [PmScheduleController::class, 'store'])
            ->middleware('permission:pm-schedules.manage')
            ->name('pm-schedules.store');

        Route::get('/pm-schedules/{pmSchedule}', [PmScheduleController::class, 'show'])
            ->middleware('permission:pm-schedules.view')
            ->name('pm-schedules.show');

        Route::get('/pm-schedules/{pmSchedule}/edit', [PmScheduleController::class, 'edit'])
            ->middleware('permission:pm-schedules.manage')
            ->name('pm-schedules.edit');

        Route::match(['put', 'patch'], '/pm-schedules/{pmSchedule}', [PmScheduleController::class, 'update'])
            ->middleware('permission:pm-schedules.manage')
            ->name('pm-schedules.update');

        Route::patch('/pm-schedules/{pmSchedule}/status', [PmScheduleController::class, 'updateStatus'])
            ->middleware('permission:pm-schedules.manage')
            ->name('pm-schedules.update-status');

        Route::post('/pm-schedules/generate', [PmScheduleController::class, 'generate'])
            ->middleware('permission:pm-schedules.manage')
            ->name('pm-schedules.generate');

        // Work Orders (PM & CM)
        Route::get('/work-orders', [WorkOrderController::class, 'index'])
            ->middleware('permission:work-orders.view')
            ->name('work-orders.index');

        Route::get('/work-orders/create', [WorkOrderController::class, 'create'])
            ->middleware('permission:work-orders.create')
            ->name('work-orders.create');

        Route::post('/work-orders', [WorkOrderController::class, 'store'])
            ->middleware('permission:work-orders.create')
            ->name('work-orders.store');

        Route::get('/work-orders/{workOrder}', [WorkOrderController::class, 'show'])
            ->middleware('permission:work-orders.view')
            ->name('work-orders.show');

        Route::post('/work-orders/{workOrder}/checklists', [WorkOrderController::class, 'submitChecklists'])
            ->middleware('permission:work-orders.execute')
            ->name('work-orders.checklists');

        Route::post('/work-orders/{workOrder}/technical-details', [WorkOrderController::class, 'recordTechnicalDetails'])
            ->middleware('permission:work-orders.execute')
            ->name('work-orders.technical-details');

        Route::patch('/work-orders/{workOrder}/transition', [WorkOrderController::class, 'transition'])
            ->middleware('permission:work-orders.execute')
            ->name('work-orders.transition');

        Route::patch('/work-orders/{workOrder}/assign', [WorkOrderController::class, 'assign'])
            ->middleware('permission:work-orders.assign')
            ->name('work-orders.assign');

        Route::get('/work-orders/{workOrder}/edit', [WorkOrderController::class, 'edit'])
            ->middleware('permission:work-orders.view')
            ->name('work-orders.edit');

        Route::match(['put', 'patch'], '/work-orders/{workOrder}', [WorkOrderController::class, 'update'])
            ->name('work-orders.update');

        Route::delete('/work-orders/{workOrder}', [WorkOrderController::class, 'destroy'])
            ->middleware('permission:work-orders.delete')
            ->name('work-orders.destroy');

        Route::post('/work-orders/{id}/restore', [WorkOrderController::class, 'restore'])
            ->middleware('permission:work-orders.restore')
            ->name('work-orders.restore');

        // Equipment Replacements
        Route::get('/replacements', [EquipmentReplacementController::class, 'index'])
            ->middleware('permission:work-orders.view')
            ->name('replacements.index');

        Route::get('/replacements/create', [EquipmentReplacementController::class, 'create'])
            ->middleware('permission:replacement.request')
            ->name('replacements.create');

        Route::post('/replacements', [EquipmentReplacementController::class, 'store'])
            ->middleware('permission:replacement.request')
            ->name('replacements.store');

        Route::get('/replacements/{equipmentReplacement}', [EquipmentReplacementController::class, 'show'])
            ->middleware('permission:work-orders.view')
            ->name('replacements.show');

        Route::post('/replacements/{equipmentReplacement}/approve', [EquipmentReplacementController::class, 'approve'])
            ->middleware('permission:replacement.approve')
            ->name('replacements.approve');

        Route::post('/replacements/{equipmentReplacement}/reject', [EquipmentReplacementController::class, 'reject'])
            ->middleware('permission:replacement.approve')
            ->name('replacements.reject');

        Route::post('/replacements/{equipmentReplacement}/install', [EquipmentReplacementController::class, 'install'])
            ->middleware('permission:work-orders.execute')
            ->name('replacements.install');

        Route::post('/replacements/{equipmentReplacement}/inspect', [EquipmentReplacementController::class, 'inspect'])
            ->middleware('permission:damages.inspect')
            ->name('replacements.inspect');

        // Maintenance Reports & KPI
        Route::get('/reports/maintenance', [MaintenanceReportController::class, 'index'])
            ->middleware('permission:maintenance-reports.view')
            ->name('reports.maintenance');

        Route::get('/reports/maintenance/export', [MaintenanceReportController::class, 'exportCsv'])
            ->middleware('permission:maintenance-reports.view')
            ->name('reports.maintenance.export');

        // Footage Request Workflow
        Route::get('/footage-requests', [FootageRequestController::class, 'index'])
            ->middleware('permission:footage-requests.view')
            ->name('footage-requests.index');

        Route::get('/footage-requests/create', [FootageRequestController::class, 'create'])
            ->middleware('permission:footage-requests.create')
            ->name('footage-requests.create');

        Route::post('/footage-requests', [FootageRequestController::class, 'store'])
            ->middleware('permission:footage-requests.create')
            ->name('footage-requests.store');

        Route::get('/footage-requests/{footageRequest}', [FootageRequestController::class, 'show'])
            ->middleware('permission:footage-requests.view')
            ->name('footage-requests.show');

        Route::post('/footage-requests/{footageRequest}/transition', [FootageRequestController::class, 'transition'])
            ->middleware('permission:footage-requests.view')
            ->name('footage-requests.transition');

        Route::post('/footage-requests/{footageRequest}/assign', [FootageRequestController::class, 'assignEngineer'])
            ->middleware('permission:footage-requests.view')
            ->name('footage-requests.assign');

        Route::get('/footage-requests/{footageRequest}/download', [FootageRequestController::class, 'downloadFootage'])
            ->middleware('permission:footage-requests.view')
            ->name('footage-requests.download');

        // CCTV Operator Room Access & Room Visit Log Management
        Route::get('/room-access/dashboard', [RoomAccessController::class, 'dashboard'])
            ->middleware('permission:room-access.view')
            ->name('room-access.dashboard');

        Route::get('/room-access/requests', [RoomAccessController::class, 'indexRequests'])
            ->middleware('permission:room-access.view')
            ->name('room-access.requests.index');

        Route::get('/room-access/requests/{accessRequest}', [RoomAccessController::class, 'showRequest'])
            ->middleware('permission:room-access.view')
            ->name('room-access.requests.show');

        Route::post('/room-access/requests/{accessRequest}/transition', [RoomAccessController::class, 'transitionRequest'])
            ->middleware('permission:room-access.view')
            ->name('room-access.requests.transition');

        Route::post('/room-access/requests/{accessRequest}/send-email', [RoomAccessController::class, 'sendEmailNotification'])
            ->middleware('permission:room-access.view')
            ->name('room-access.requests.send-email');

        Route::get('/room-access/visits', [RoomAccessController::class, 'indexVisits'])
            ->middleware('permission:room-access.view')
            ->name('room-access.visits.index');

        Route::get('/room-access/visits/{visitLog}', [RoomAccessController::class, 'showVisit'])
            ->middleware('permission:room-access.view')
            ->name('room-access.visits.show');

        Route::post('/room-access/visits/check-in-qr', [RoomAccessController::class, 'checkInQr'])
            ->middleware('permission:room-access.manage-visits')
            ->name('room-access.visits.check-in-qr');

        Route::post('/room-access/visits/walk-in', [RoomAccessController::class, 'registerWalkIn'])
            ->middleware('permission:room-access.manage-visits')
            ->name('room-access.visits.walk-in');

        Route::post('/room-access/visits/{visitLog}/check-in', [RoomAccessController::class, 'checkInManual'])
            ->middleware('permission:room-access.manage-visits')
            ->name('room-access.visits.check-in');

        Route::post('/room-access/visits/{visitLog}/authorize-walk-in', [RoomAccessController::class, 'authorizeWalkIn'])
            ->middleware('permission:room-access.view')
            ->name('room-access.visits.authorize-walk-in');

        Route::post('/room-access/visits/{visitLog}/check-out', [RoomAccessController::class, 'checkOut'])
            ->middleware('permission:room-access.manage-visits')
            ->name('room-access.visits.check-out');

        // Footage Request & Room Access Reports & Exports
        Route::get('/reports/footage-room-access', [RoomAccessController::class, 'reports'])
            ->middleware('permission:room-access.reports')
            ->name('reports.footage-room-access');

        Route::get('/reports/footage-room-access/export-excel', [RoomAccessController::class, 'exportExcel'])
            ->middleware('permission:room-access.reports')
            ->name('reports.footage-room-access.export-excel');

        Route::get('/reports/footage-room-access/export-pdf', [RoomAccessController::class, 'exportPdf'])
            ->middleware('permission:room-access.reports')
            ->name('reports.footage-room-access.export-pdf');
    });
});

// Local Development & Testing Quick Role Switcher (Simulasi Multi-Role Tanpa Logout)
if (app()->environment('local', 'testing') || config('app.debug')) {
    Route::post('/dev/switch-user/{user}', [DevRoleSwitcherController::class, 'switchUser'])->name('dev.switch-user');
    Route::post('/dev/switch-role/{role}', [DevRoleSwitcherController::class, 'switchRole'])->name('dev.switch-role');
    Route::post('/dev/restore-user', [DevRoleSwitcherController::class, 'restoreOriginal'])->name('dev.restore-user');
}
