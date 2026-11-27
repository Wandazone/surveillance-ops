<?php

namespace App\Http\Controllers;

use App\Models\RoomAccessRequest;
use App\Services\RoomAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicAccessRequestController extends Controller
{
    public function __construct(
        protected RoomAccessService $roomAccessService
    ) {}

    /**
     * Show the public CCTV Operator Room Access Request page at /public/access-request.
     */
    public function create(Request $request): View
    {
        $activeTab = $request->input('type', 'internal') === 'external' ? 'external' : 'internal';

        // Generate a simple anti-abuse challenge in session
        $numA = random_int(2, 9);
        $numB = random_int(2, 9);
        $request->session()->put('public_access_challenge_answer', $numA + $numB);
        $challengeQuestion = "{$numA} + {$numB}";

        return view('public.access-request.create', compact('activeTab', 'challengeQuestion'));
    }

    /**
     * Store a public CCTV Operator Room Access Request (Internal or External).
     */
    public function store(Request $request): RedirectResponse
    {
        // Honeypot check against automated bots
        if ($request->filled('website_url')) {
            abort(422, 'Automated spam submission detected.');
        }

        // Optional math challenge verification if session challenge was set and submitted
        if ($request->has('challenge_answer') && $request->session()->has('public_access_challenge_answer')) {
            $expected = (int) $request->session()->get('public_access_challenge_answer');
            if ((int) $request->input('challenge_answer') !== $expected) {
                return back()
                    ->withInput()
                    ->withErrors(['challenge_answer' => 'Security verification answer is incorrect. Please try again.']);
            }
        }

        $requesterType = $request->input('requester_type', 'internal');

        if ($requesterType === 'external') {
            $validated = $request->validate([
                'requester_type' => ['required', 'in:external'],
                'company_organization' => ['required', 'string', 'max:150'],
                'visitor_name' => ['required_without:requester_name', 'nullable', 'string', 'max:150'],
                'requester_name' => ['required_without:visitor_name', 'nullable', 'string', 'max:150'],
                'position' => ['nullable', 'string', 'max:120'],
                'identity_number' => ['nullable', 'string', 'max:80'],
                'contact_number' => ['required', 'string', 'max:60'],
                'email' => ['nullable', 'email', 'max:150'],
                'visit_purpose' => ['required', 'string', 'max:1000'],
                'visit_date' => ['required', 'date'],
                'planned_check_in_at' => ['required', 'date'],
                'planned_check_out_at' => ['required', 'date', 'after:planned_check_in_at'],
                'number_of_visitors' => ['required', 'integer', 'min:1', 'max:50'],
                'visitor_list' => ['nullable'],
                'internal_host_name' => ['required', 'string', 'max:150'],
                'supporting_documents_files' => ['nullable', 'array'],
                'supporting_documents_files.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            ]);
            $validated['requester_name'] = $validated['requester_name'] ?? $validated['visitor_name'];
        } else {
            $validated = $request->validate([
                'requester_type' => ['required', 'in:internal'],
                'requester_name' => ['required', 'string', 'max:150'],
                'employee_id' => ['required', 'string', 'max:80'],
                'department' => ['required', 'string', 'max:120'],
                'position' => ['nullable', 'string', 'max:120'],
                'contact_number' => ['required', 'string', 'max:60'],
                'email' => ['nullable', 'email', 'max:150'],
                'visit_purpose' => ['required', 'string', 'max:1000'],
                'visit_date' => ['required', 'date'],
                'planned_check_in_at' => ['required', 'date'],
                'planned_check_out_at' => ['required', 'date', 'after:planned_check_in_at'],
                'number_of_visitors' => ['required', 'integer', 'min:1', 'max:50'],
                'additional_visitor_names' => ['nullable'],
                'visitor_list' => ['nullable'],
                'internal_host_name' => ['required', 'string', 'max:150'],
                'supporting_documents_files' => ['nullable', 'array'],
                'supporting_documents_files.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            ]);
        }

        $accessRequest = $this->roomAccessService->createAccessRequest(
            $validated,
            $request->user(),
            $request
        );

        return redirect()
            ->route('public.access-request.track', [
                'request_number' => $accessRequest->request_number,
                'tracking_token' => $accessRequest->tracking_token,
            ])
            ->with('success', "Access Request {$accessRequest->request_number} submitted. Save your Request ID and Tracking Reference below to check your approval status and QR pass.");
    }

    /**
     * Public status tracking page using secure Request ID + Tracking Token.
     */
    public function track(Request $request): View
    {
        $requestNumber = trim((string) $request->input('request_number', ''));
        $trackingToken = trim((string) $request->input('tracking_token', ''));

        $accessRequest = null;
        $lookupError = null;

        if ($requestNumber !== '' || $trackingToken !== '') {
            if ($requestNumber === '' || $trackingToken === '') {
                $lookupError = 'Both Access Request ID and Secure Tracking Reference are required.';
            } else {
                $accessRequest = RoomAccessRequest::with(['events'])
                    ->where('request_number', $requestNumber)
                    ->where('tracking_token', $trackingToken)
                    ->first();

                if (! $accessRequest) {
                    $lookupError = 'No matching access request found for the provided Request ID and Tracking Reference.';
                }
            }
        }

        return view('public.access-request.track', compact('accessRequest', 'requestNumber', 'trackingToken', 'lookupError'));
    }
}
