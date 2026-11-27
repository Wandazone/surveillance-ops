<?php

namespace App\Http\Controllers;

use App\Enums\RoomAccessRequestStatus;
use App\Enums\RoomVisitStatus;
use App\Models\RoomAccessRequest;
use App\Models\RoomVisitLog;
use App\Services\RoomAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RoomAccessController extends Controller
{
    public function __construct(
        protected RoomAccessService $roomAccessService
    ) {}

    /**
     * Operator Dashboard: Room Access Monitoring & Quick Actions.
     */
    public function dashboard(): View
    {
        $monitoring = $this->roomAccessService->getOperatorMonitoringDashboard();

        return view('room-access.dashboard', $monitoring);
    }

    /**
     * List all CCTV Operator Room Access Requests for internal review and approval.
     */
    public function indexRequests(Request $request): View
    {
        $query = RoomAccessRequest::with(['approver', 'visitLogs'])
            ->latest();

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('request_number', 'like', "%{$search}%")
                    ->orWhere('requester_name', 'like', "%{$search}%")
                    ->orWhere('company_organization', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%")
                    ->orWhere('internal_host_name', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($type = $request->input('requester_type')) {
            $query->where('requester_type', $type);
        }

        $accessRequests = $query->paginate(15)->withQueryString();

        return view('room-access.requests-index', compact('accessRequests'));
    }

    /**
     * Display a specific CCTV Operator Room Access Request.
     */
    public function showRequest(RoomAccessRequest $accessRequest): View
    {
        $accessRequest->load(['hostVerifier', 'securityReviewer', 'approver', 'visitLogs.operatorOnDuty', 'events.actor']);

        return view('room-access.requests-show', compact('accessRequest'));
    }

    /**
     * Transition a Room Access Request along its workflow:
     * Submitted -> Host Verification -> Security Review -> Authorized Approval -> Approved / Rejected -> Scheduled
     */
    public function transitionRequest(Request $request, RoomAccessRequest $accessRequest): RedirectResponse
    {
        $validated = $request->validate([
            'target_status' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'rejection_reason' => ['nullable', 'string', 'max:2000'],
            'email' => ['nullable', 'email', 'max:150'],
            'planned_check_in_at' => ['nullable', 'date'],
            'planned_check_out_at' => ['nullable', 'date'],
            'room_area' => ['nullable', 'string', 'max:150'],
        ]);

        $targetStatus = RoomAccessRequestStatus::from($validated['target_status']);
        $user = $request->user();

        $authorized = match ($targetStatus) {
            RoomAccessRequestStatus::HOST_VERIFICATION => $user->can('room-access.verify-host') || $user->can('room-access.approve') || $user->can('room-access.review-security'),
            RoomAccessRequestStatus::SECURITY_REVIEW => $user->can('room-access.review-security') || $user->can('room-access.approve'),
            RoomAccessRequestStatus::AUTHORIZED_APPROVAL => $user->can('room-access.review-security') || $user->can('room-access.approve'),
            RoomAccessRequestStatus::APPROVED, RoomAccessRequestStatus::SCHEDULED => $user->can('room-access.approve'),
            RoomAccessRequestStatus::REJECTED => $user->can('room-access.approve') || $user->can('room-access.review-security'),
            default => false,
        };

        if (! $authorized) {
            abort(403, 'You do not have permission to perform this access request workflow transition.');
        }

        $this->roomAccessService->transitionAccessRequest(
            $accessRequest,
            $targetStatus,
            $user,
            $validated,
            $request
        );

        return redirect()
            ->route('room-access.requests.show', $accessRequest)
            ->with('success', "Access Request {$accessRequest->request_number} updated to {$targetStatus->label()}.");
    }

    /**
     * Send or resend email notification with visit schedule & QR code to the requester.
     */
    public function sendEmailNotification(Request $request, RoomAccessRequest $accessRequest): RedirectResponse
    {
        if (! $request->user()->can('room-access.approve') && ! $request->user()->can('room-access.view')) {
            abort(403, 'Unauthorized.');
        }

        $validated = $request->validate([
            'email' => ['nullable', 'email', 'max:150'],
            'custom_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! empty($validated['email'])) {
            $accessRequest->update(['email' => trim($validated['email'])]);
        }

        $sent = $this->roomAccessService->sendRequesterEmailNotification(
            $accessRequest,
            $request->user(),
            $validated['custom_notes'] ?? null,
            $request
        );

        if (! $sent) {
            return back()->with('error', 'Gagal mengirim email notifikasi. Pastikan konfigurasi email atau alamat penerima valid.');
        }

        return back()->with('success', "Notifikasi email dan jadwal kunjungan CCTV berhasil dikirim ke {$accessRequest->email}.");
    }

    /**
     * Display the Room Visit Log list with filters.
     */
    public function indexVisits(Request $request): View
    {
        $this->roomAccessService->syncOverdueVisits();

        $query = RoomVisitLog::with(['accessRequest', 'operatorOnDuty', 'walkInAuthorizedBy'])
            ->latest();

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('visit_log_number', 'like', "%{$search}%")
                    ->orWhere('visitor_name', 'like', "%{$search}%")
                    ->orWhere('department_or_company', 'like', "%{$search}%")
                    ->orWhere('host_pic_name', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($visitorType = $request->input('visitor_type')) {
            $query->where('visitor_type', $visitorType);
        }

        if ($request->boolean('walk_in_only')) {
            $query->where('is_walk_in', true);
        }

        $visitLogs = $query->paginate(15)->withQueryString();

        return view('room-access.visits-index', compact('visitLogs'));
    }

    /**
     * Display details of a single Room Visit Log entry.
     */
    public function showVisit(RoomVisitLog $visitLog): View
    {
        $this->roomAccessService->syncOverdueVisits();
        $visitLog->load(['accessRequest', 'operatorOnDuty', 'walkInAuthorizedBy', 'events.actor']);

        return view('room-access.visits-show', compact('visitLog'));
    }

    /**
     * Check-in a visitor using an approved QR code token.
     */
    public function checkInQr(Request $request): RedirectResponse
    {
        if (! $request->user()->can('room-access.manage-visits')) {
            abort(403, 'Unauthorized to perform room check-in.');
        }

        $validated = $request->validate([
            'qr_token' => ['required', 'string', 'max:120'],
            'visit_log_id' => ['nullable', 'integer', 'exists:room_visit_logs,id'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $result = $this->roomAccessService->checkInByQr(
            $validated['qr_token'],
            $request->user(),
            isset($validated['visit_log_id']) ? (int) $validated['visit_log_id'] : null,
            $validated['remarks'] ?? null,
            $request
        );

        $count = count($result['checked_in_logs']);

        return back()->with('success', "Successfully checked in {$count} visitor(s) via QR Code ({$result['access_request']->request_number}).");
    }

    /**
     * Perform manual check-in of a scheduled or authorized walk-in visitor.
     */
    public function checkInManual(Request $request, RoomVisitLog $visitLog): RedirectResponse
    {
        if (! $request->user()->can('room-access.manage-visits')) {
            abort(403, 'Unauthorized to perform manual check-in.');
        }

        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:1000'],
            'evidence_photos' => ['nullable', 'array'],
            'evidence_photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $this->roomAccessService->manualCheckIn($visitLog, $request->user(), $validated, $request);

        return back()->with('success', "Visitor {$visitLog->visitor_name} ({$visitLog->visit_log_number}) checked in.");
    }

    /**
     * Register an exceptional walk-in visit requiring justification and authorization.
     */
    public function registerWalkIn(Request $request): RedirectResponse
    {
        if (! $request->user()->can('room-access.manage-visits')) {
            abort(403, 'Unauthorized to register walk-in visitors.');
        }

        $validated = $request->validate([
            'visitor_name' => ['required', 'string', 'max:150'],
            'visitor_type' => ['required', 'in:internal,external'],
            'department_or_company' => ['required', 'string', 'max:150'],
            'identity_reference' => ['nullable', 'string', 'max:100'],
            'contact_number' => ['nullable', 'string', 'max:60'],
            'visit_purpose' => ['required', 'string', 'max:1000'],
            'room_area' => ['nullable', 'string', 'max:120'],
            'host_pic_name' => ['required', 'string', 'max:150'],
            'planned_check_in_at' => ['nullable', 'date'],
            'planned_check_out_at' => ['nullable', 'date'],
            'walk_in_justification' => ['required', 'string', 'max:2000'],
            'immediate_check_in' => ['nullable', 'boolean'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'evidence_photos' => ['nullable', 'array'],
            'evidence_photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $visitLog = $this->roomAccessService->registerWalkIn($validated, $request->user(), $request);

        return redirect()
            ->route('room-access.visits.show', $visitLog)
            ->with('success', "Walk-in visit {$visitLog->visit_log_number} registered.");
    }

    /**
     * Authorize or reject a pending walk-in visit.
     */
    public function authorizeWalkIn(Request $request, RoomVisitLog $visitLog): RedirectResponse
    {
        if (! $request->user()->can('room-access.authorize-walkin') && ! $request->user()->can('room-access.approve')) {
            abort(403, 'You do not have permission to authorize exceptional walk-in visits.');
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'check_in_now' => ['nullable', 'boolean'],
        ]);

        $approve = $validated['decision'] === 'approve';
        $this->roomAccessService->authorizeWalkIn(
            $visitLog,
            $request->user(),
            $approve,
            $validated['notes'] ?? null,
            (bool) ($validated['check_in_now'] ?? true),
            $request
        );

        return back()->with('success', $approve ? 'Walk-in visit authorized.' : 'Walk-in visit rejected.');
    }

    /**
     * Check-out a Checked-in or Overdue visitor.
     */
    public function checkOut(Request $request, RoomVisitLog $visitLog): RedirectResponse
    {
        if (! $request->user()->can('room-access.manage-visits')) {
            abort(403, 'Unauthorized to perform visitor check-out.');
        }

        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:1000'],
            'evidence_photos' => ['nullable', 'array'],
            'evidence_photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $this->roomAccessService->checkOutVisitor($visitLog, $request->user(), $validated, $request);

        return back()->with('success', "Visitor {$visitLog->visitor_name} ({$visitLog->visit_log_number}) checked out.");
    }

    /**
     * Display the integrated Footage Request & CCTV Room Access Reporting & Audit center.
     */
    public function reports(Request $request): View
    {
        $period = $request->input('period', 'monthly');
        if (! in_array($period, ['daily', 'weekly', 'monthly', 'yearly', 'custom'], true)) {
            $period = 'monthly';
        }

        $analytics = $this->roomAccessService->getReportingAnalytics(
            $period,
            $request->input('start_date'),
            $request->input('end_date')
        );

        return view('reports.footage-room-access', $analytics);
    }

    /**
     * Export Footage Request & Room Access analytics and logs to Excel-compatible CSV/XLS.
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $period = $request->input('period', 'monthly');
        $analytics = $this->roomAccessService->getReportingAnalytics(
            $period,
            $request->input('start_date'),
            $request->input('end_date')
        );

        $filename = 'srv-ops-footage-room-access-'.$period.'-'.Carbon::now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($analytics) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for Excel compatibility
            fwrite($out, "\xEF\xBB\xBF");

            $sanitize = static function (mixed $val): string {
                $str = (string) ($val ?? '');
                if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
                    return "'".$str;
                }

                return $str;
            };

            fputcsv($out, ['SRV-OPS FOOTAGE REQUEST & CCTV ROOM ACCESS REPORT']);
            fputcsv($out, ['Period', strtoupper($analytics['period']), $analytics['from']->format('Y-m-d H:i'), $analytics['to']->format('Y-m-d H:i')]);
            fputcsv($out, []);

            // Summary KPIs
            fputcsv($out, ['SUMMARY STATISTICS', 'Total', 'Internal', 'External', 'Approved', 'Rejected', 'Completed / Checked-out', 'Overdue']);
            fputcsv($out, [
                'Footage Requests',
                $analytics['footage_stats']['total'],
                $analytics['footage_stats']['internal'],
                $analytics['footage_stats']['external'],
                $analytics['footage_stats']['approved'],
                $analytics['footage_stats']['rejected'],
                $analytics['footage_stats']['completed'],
                $analytics['footage_stats']['overdue'],
            ]);
            fputcsv($out, [
                'Room Access Requests',
                $analytics['access_stats']['total'],
                $analytics['access_stats']['internal'],
                $analytics['access_stats']['external'],
                $analytics['access_stats']['approved'],
                $analytics['access_stats']['rejected'],
                '-',
                '-',
            ]);
            fputcsv($out, [
                'Room Visit Logs',
                $analytics['visit_stats']['total'],
                $analytics['visit_stats']['internal'],
                $analytics['visit_stats']['external'],
                '-',
                '-',
                $analytics['visit_stats']['checked_out'],
                $analytics['visit_stats']['overdue'],
            ]);
            fputcsv($out, ['Average Visit Duration (Mins)', $analytics['visit_stats']['avg_duration_minutes'], 'Min', $analytics['visit_stats']['min_duration_minutes'], 'Max', $analytics['visit_stats']['max_duration_minutes']]);
            fputcsv($out, []);

            // Footage Requests Detail
            fputcsv($out, ['FOOTAGE REQUESTS']);
            fputcsv($out, ['Request ID', 'Requester Type', 'Requester Name', 'Department / Company', 'Incident Location', 'Camera ID', 'Purpose', 'Approval Status', 'Workflow Status', 'Created At']);
            foreach ($analytics['footage_list'] as $fr) {
                $statusVal = $fr->status instanceof \BackedEnum ? $fr->status->value : (string) $fr->status;
                fputcsv($out, [
                    $sanitize($fr->request_number),
                    $sanitize($fr->requester_type),
                    $sanitize($fr->requester_name),
                    $sanitize($fr->department ?: $fr->company_organization),
                    $sanitize($fr->incident_location),
                    $sanitize($fr->camera_id),
                    $sanitize($fr->purpose),
                    $sanitize($fr->approval_status),
                    $sanitize($statusVal),
                    $fr->created_at?->format('Y-m-d H:i:s'),
                ]);
            }
            fputcsv($out, []);

            // Room Visit Logs Detail
            fputcsv($out, ['ROOM VISIT LOGS']);
            fputcsv($out, ['Visit Log ID', 'Access Request ID', 'Visitor Name', 'Visitor Type', 'Department / Company', 'Host / PIC', 'Check-in Time', 'Check-out Time', 'Duration (Mins)', 'Status']);
            foreach ($analytics['visit_list'] as $vl) {
                $statusVal = $vl->status instanceof RoomVisitStatus ? $vl->status->value : (string) $vl->status;
                fputcsv($out, [
                    $sanitize($vl->visit_log_number),
                    $sanitize($vl->accessRequest?->request_number ?: 'WALK-IN'),
                    $sanitize($vl->visitor_name),
                    $sanitize($vl->visitor_type),
                    $sanitize($vl->department_or_company),
                    $sanitize($vl->host_pic_name),
                    $vl->actual_check_in_at?->format('Y-m-d H:i:s') ?: '-',
                    $vl->actual_check_out_at?->format('Y-m-d H:i:s') ?: '-',
                    $vl->durationMinutes() ?? '-',
                    $sanitize($statusVal),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Export Footage Request & Room Access Report as PDF document.
     */
    public function exportPdf(Request $request): Response
    {
        $period = $request->input('period', 'monthly');
        $analytics = $this->roomAccessService->getReportingAnalytics(
            $period,
            $request->input('start_date'),
            $request->input('end_date')
        );

        $lines = [
            'SRV-OPS FOOTAGE REQUEST & CCTV ROOM ACCESS REPORT',
            'Period: '.strtoupper($analytics['period']).' ('.$analytics['from']->format('Y-m-d').' to '.$analytics['to']->format('Y-m-d').')',
            'Generated At: '.Carbon::now()->format('Y-m-d H:i:s'),
            '----------------------------------------------------------------------',
            sprintf(
                'Footage Requests : Total=%d | Internal=%d | External=%d | Approved=%d | Rejected=%d | Completed=%d | Overdue=%d',
                $analytics['footage_stats']['total'],
                $analytics['footage_stats']['internal'],
                $analytics['footage_stats']['external'],
                $analytics['footage_stats']['approved'],
                $analytics['footage_stats']['rejected'],
                $analytics['footage_stats']['completed'],
                $analytics['footage_stats']['overdue']
            ),
            sprintf(
                'Access Requests  : Total=%d | Internal=%d | External=%d | Approved=%d | Rejected=%d',
                $analytics['access_stats']['total'],
                $analytics['access_stats']['internal'],
                $analytics['access_stats']['external'],
                $analytics['access_stats']['approved'],
                $analytics['access_stats']['rejected']
            ),
            sprintf(
                'Room Visit Logs  : Total=%d | Internal=%d | External=%d | Walk-ins=%d | Checked-out=%d | Overdue=%d | Avg Duration=%d mins',
                $analytics['visit_stats']['total'],
                $analytics['visit_stats']['internal'],
                $analytics['visit_stats']['external'],
                $analytics['visit_stats']['walk_ins'],
                $analytics['visit_stats']['checked_out'],
                $analytics['visit_stats']['overdue'],
                $analytics['visit_stats']['avg_duration_minutes']
            ),
            '----------------------------------------------------------------------',
            'TOP DEPARTMENTS / COMPANIES:',
        ];

        foreach ($analytics['top_departments_companies'] as $dept) {
            $lines[] = sprintf(' - %s (%s): %d visit(s)', $dept['name'], strtoupper($dept['visitor_type']), $dept['visits_count']);
        }

        $lines[] = '----------------------------------------------------------------------';
        $lines[] = 'RECENT FOOTAGE REQUESTS:';
        foreach ($analytics['footage_list']->take(10) as $fr) {
            $lines[] = sprintf(
                ' [%s] %s (%s) - %s - Status: %s',
                $fr->request_number,
                $fr->requester_name,
                strtoupper($fr->requester_type),
                $fr->incident_location,
                $fr->status->label()
            );
        }

        $lines[] = '----------------------------------------------------------------------';
        $lines[] = 'RECENT ROOM VISIT LOGS:';
        foreach ($analytics['visit_list']->take(10) as $vl) {
            $lines[] = sprintf(
                ' [%s] %s (%s) - %s - Status: %s',
                $vl->visit_log_number,
                $vl->visitor_name,
                strtoupper($vl->visitor_type),
                $vl->department_or_company ?: '-',
                $vl->status->label()
            );
        }

        $pdfContent = $this->buildSimplePdfDocument($lines);
        $filename = 'srv-ops-footage-room-access-'.$period.'-'.Carbon::now()->format('Ymd-His').'.pdf';

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Build a valid minimal PDF 1.4 binary document from plain text lines without external extensions.
     *
     * @param  list<string>  $lines
     */
    protected function buildSimplePdfDocument(array $lines): string
    {
        $escapedLines = [];
        foreach ($lines as $idx => $line) {
            $clean = preg_replace('/[^\x20-\x7E]/', '', $line) ?? '';
            $clean = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);
            $offset = $idx === 0 ? '0 0 Td' : '0 -14 Td';
            $escapedLines[] = "{$offset} ({$clean}) Tj";
        }

        $streamBody = "BT\n/F1 9 Tf\n40 790 Td\n".implode("\n", $escapedLines)."\nET";
        $streamLength = strlen($streamBody);

        $objects = [
            "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj",
            "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj",
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj",
            "4 0 obj\n<< /Length {$streamLength} >>\nstream\n{$streamBody}\nendstream\nendobj",
            "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>\nendobj",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj."\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        foreach ($offsets as $off) {
            $pdf .= sprintf("%010d 00000 n \n", $off);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }
}
