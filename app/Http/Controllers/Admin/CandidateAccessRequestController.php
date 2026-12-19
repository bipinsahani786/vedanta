<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\SchoolCandidateAccessSharedMail;
use App\Models\CandidateAccessLog;
use App\Models\CandidateAccessRequest;
use App\Models\CandidateJobAccessRequest;
use App\Notifications\SchoolProfileAccessReviewed;
use App\Services\SchoolCandidateAccessService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class CandidateAccessRequestController extends Controller
{
    public function __construct(private readonly SchoolCandidateAccessService $accessService)
    {
    }

    public function index(Request $request)
    {
        $ready = $this->accessService->isFeatureReady();

        $jobAccessReady = Schema::hasTable('candidate_job_access_requests');
        $jobAccessStats = [
            'total' => 0,
            'pending' => 0,
            'approved' => 0,
            'declined' => 0,
        ];
        $jobAccessRequests = new LengthAwarePaginator([], 0, 15);

        if ($jobAccessReady) {
            $jobAccessStats = [
                'total' => CandidateJobAccessRequest::count(),
                'pending' => CandidateJobAccessRequest::where('status', CandidateJobAccessRequest::STATUS_PENDING)->count(),
                'approved' => CandidateJobAccessRequest::where('status', CandidateJobAccessRequest::STATUS_APPROVED)->count(),
                'declined' => CandidateJobAccessRequest::where('status', CandidateJobAccessRequest::STATUS_DECLINED)->count(),
            ];

            $jobQuery = CandidateJobAccessRequest::with([
                'candidate.profile.category',
                'candidate.profile.subject',
                'jobPost.city',
                'jobPost.state',
                'reviewer',
            ]);

            if ($jobStatus = trim((string) $request->input('job_status', ''))) {
                $jobQuery->where('status', $jobStatus);
            }

            if ($jobSearch = \App\Support\AdminSearchHelper::term($request->input('job_search', ''))) {
                $jobQuery->where(function ($jq) use ($jobSearch) {
                    $jq->where('status', 'like', "%{$jobSearch}%")
                        ->orWhere('candidate_note', 'like', "%{$jobSearch}%")
                        ->orWhereHas('candidate', function ($cq) use ($jobSearch) {
                            $cq->where('name', 'like', "%{$jobSearch}%")
                                ->orWhere('email', 'like', "%{$jobSearch}%")
                                ->orWhereHas('profile', function ($cp) use ($jobSearch) {
                                    $cp->where('vpa_id', 'like', "%{$jobSearch}%")
                                        ->orWhere('agreement_id', 'like', "%{$jobSearch}%");
                                });
                            \App\Support\AdminSearchHelper::orWherePhoneLike($cq, 'phone', $jobSearch);
                        })->orWhereHas('jobPost', function ($pq) use ($jobSearch) {
                            $pq->where('title', 'like', "%{$jobSearch}%")
                                ->orWhere('school_name', 'like', "%{$jobSearch}%")
                                ->orWhereHas('city', fn ($c) => $c->where('name', 'like', "%{$jobSearch}%"))
                                ->orWhereHas('state', fn ($s) => $s->where('name', 'like', "%{$jobSearch}%"))
                                ->orWhereHas('subject', fn ($sub) => $sub->where('name', 'like', "%{$jobSearch}%"));
                            $jobIds = \App\Support\AdminSearchHelper::extractJobIds($jobSearch);
                            if (! empty($jobIds)) {
                                $pq->orWhereIn('job_posts.id', $jobIds);
                            }
                        });
                });
            }

            $jobAccessRequests = $jobQuery
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->latest('updated_at')
                ->paginate(15, ['*'], 'job_page')
                ->withQueryString();
        }

        if (! $ready) {
            return view('admin.access-requests.index', [
                'featureReady' => false,
                'jobAccessReady' => $jobAccessReady,
                'activeTab' => $request->input('tab', $jobAccessStats['pending'] > 0 ? 'candidate' : 'school'),
                'requests' => new LengthAwarePaginator([], 0, 15),
                'recentLogs' => collect(),
                'stats' => ['total' => 0, 'pending' => 0, 'approved' => 0, 'partially_approved' => 0, 'declined' => 0],
                'jobAccessRequests' => $jobAccessRequests,
                'jobAccessStats' => $jobAccessStats,
            ]);
        }

        $stats = [
            'total' => CandidateAccessRequest::count(),
            'pending' => CandidateAccessRequest::where('status', CandidateAccessRequest::STATUS_PENDING)->count(),
            'approved' => CandidateAccessRequest::where('status', CandidateAccessRequest::STATUS_APPROVED)->count(),
            'partially_approved' => CandidateAccessRequest::where('status', CandidateAccessRequest::STATUS_PARTIALLY_APPROVED)->count(),
            'declined' => CandidateAccessRequest::where('status', CandidateAccessRequest::STATUS_DECLINED)->count(),
        ];

        $query = CandidateAccessRequest::with([
            'school.employerProfile',
            'candidate.profile.category',
            'candidate.profile.subject',
            'candidate.profile.highestQualification',
            'reviewer',
        ]);

        if ($status = trim((string) $request->input('status', ''))) {
            $query->where('status', $status);
        }

        if ($search = \App\Support\AdminSearchHelper::term($request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('status', 'like', "%{$search}%")
                    ->orWhereHas('school', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhereHas('employerProfile', fn ($ep) => $ep->where('school_name', 'like', "%{$search}%"));
                        \App\Support\AdminSearchHelper::orWherePhoneLike($sq, 'phone', $search);
                    })->orWhereHas('candidate', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhereHas('profile', function ($cp) use ($search) {
                                $cp->where('vpa_id', 'like', "%{$search}%")
                                    ->orWhereHas('subject', fn ($sub) => $sub->where('name', 'like', "%{$search}%"))
                                    ->orWhereHas('category', fn ($cat) => $cat->where('name', 'like', "%{$search}%"));
                            });
                        \App\Support\AdminSearchHelper::orWherePhoneLike($cq, 'phone', $search);
                    });
            });
        }

        $requests = $query
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        $recentLogs = CandidateAccessLog::with([
            'school.employerProfile',
            'candidate.profile',
            'actor',
        ])
            ->latest('created_at')
            ->latest('id')
            ->take(25)
            ->get();

        $activeTab = $request->input('tab');
        if (! in_array($activeTab, ['school', 'candidate'], true)) {
            $activeTab = ($jobAccessStats['pending'] > 0 && $stats['pending'] === 0) ? 'candidate' : 'school';
        }

        return view('admin.access-requests.index', [
            'featureReady' => true,
            'jobAccessReady' => $jobAccessReady,
            'activeTab' => $activeTab,
            'requests' => $requests,
            'recentLogs' => $recentLogs,
            'stats' => $stats,
            'jobAccessRequests' => $jobAccessRequests,
            'jobAccessStats' => $jobAccessStats,
        ]);
    }

    public function show($id)
    {
        abort_unless(Schema::hasTable('candidate_access_requests'), 404);

        $accessRequest = CandidateAccessRequest::with([
            'school.employerProfile',
            'candidate.profile.category',
            'candidate.profile.subject',
            'candidate.profile.specialization',
            'candidate.profile.highestQualification',
            'candidate.profile.preferredState',
            'candidate.profile.preferredCity',
            'reviewer',
            'logs.actor',
        ])->findOrFail($id);

        return view('admin.access-requests.show', compact('accessRequest'));
    }

    public function review(Request $request, $id)
    {
        abort_unless($this->accessService->isFeatureReady(), 503);

        $accessRequest = CandidateAccessRequest::with([
            'school.employerProfile',
            'candidate.profile.category',
            'candidate.profile.subject',
            'candidate.profile.highestQualification',
            'candidate.profile.preferredState',
            'candidate.profile.preferredCity',
        ])->findOrFail($id);

        $validated = $request->validate([
            'decision' => 'required|in:approve,decline',
            'delivery_method' => 'required_if:decision,approve|nullable|in:dashboard,email,both',
            'admin_notes' => 'nullable|string|max:1000',
            'can_view_photo' => 'nullable|boolean',
            'can_view_full_profile' => 'nullable|boolean',
            'can_view_cv' => 'nullable|boolean',
            'can_view_contact' => 'nullable|boolean',
        ]);

        $school = $accessRequest->school;
        $candidate = $accessRequest->candidate;
        $schoolName = $school?->employerProfile?->school_name ?: ($school?->name ?? 'School');
        $candidateRef = $candidate?->profile?->vpa_id ?: ($candidate?->name ?? ('Candidate #' . $accessRequest->candidate_user_id));

        if ($validated['decision'] === 'decline') {
            $reason = trim((string) ($validated['admin_notes'] ?? ''));
            if ($reason === '') {
                return back()->withInput()->withErrors([
                    'admin_notes' => 'Please enter a reason before declining the access request.',
                ]);
            }

            $accessRequest->update([
                'status' => CandidateAccessRequest::STATUS_DECLINED,
                'can_view_photo' => false,
                'can_view_full_profile' => false,
                'can_view_cv' => false,
                'can_view_contact' => false,
                'admin_notes' => $reason,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            $this->accessService->recordAccessLog($accessRequest->fresh(), 'declined', auth()->id(), $reason);

            if ($school) {
                try {
                    $school->notify(new SchoolProfileAccessReviewed($accessRequest->fresh(), $candidateRef));
                } catch (Throwable $e) {
                    Log::warning('Failed notifying school on access decline', ['request_id' => $accessRequest->id, 'error' => $e->getMessage()]);
                }
            }

            return redirect()
                ->route('admin.access-requests.show', $accessRequest->id)
                ->with('success', "Access request from {$schoolName} has been declined and logged.");
        }

        $photo = $request->boolean('can_view_photo');
        $fullProfile = $request->boolean('can_view_full_profile');
        $cv = $request->boolean('can_view_cv');
        $contact = $request->boolean('can_view_contact');

        if (! $photo && ! $fullProfile && ! $cv && ! $contact) {
            return back()->withInput()->withErrors([
                'permissions' => 'Please grant at least one field permission (Photo, Full Profile, CV, or Contact) or choose Decline.',
            ]);
        }

        $allGranted = $photo && $fullProfile && $cv && $contact;
        $computedStatus = $allGranted
            ? CandidateAccessRequest::STATUS_APPROVED
            : CandidateAccessRequest::STATUS_PARTIALLY_APPROVED;

        $deliveryMethod = $validated['delivery_method'] ?? CandidateAccessRequest::DELIVERY_DASHBOARD;
        $notes = ! empty($validated['admin_notes']) ? trim($validated['admin_notes']) : null;

        $accessRequest->update([
            'status' => $computedStatus,
            'can_view_photo' => $photo,
            'can_view_full_profile' => $fullProfile,
            'can_view_cv' => $cv,
            'can_view_contact' => $contact,
            'delivery_method' => $deliveryMethod,
            'admin_notes' => $notes,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        $freshRequest = $accessRequest->fresh([
            'school.employerProfile',
            'candidate.profile.category',
            'candidate.profile.subject',
            'candidate.profile.highestQualification',
            'candidate.profile.preferredState',
            'candidate.profile.preferredCity',
        ]);

        $this->accessService->recordAccessLog($freshRequest, $computedStatus, auth()->id(), $notes);

        $emailStatusMsg = '';
        if (in_array($deliveryMethod, [CandidateAccessRequest::DELIVERY_EMAIL, CandidateAccessRequest::DELIVERY_BOTH], true) && $school && ! empty($school->email)) {
            try {
                Mail::to($school->email)->send(new SchoolCandidateAccessSharedMail($freshRequest, $schoolName, $candidateRef));
                $freshRequest->forceFill(['email_sent_at' => now()])->save();
                $this->accessService->recordAccessLog(
                    $freshRequest->fresh(),
                    'email_shared',
                    auth()->id(),
                    "Shared approved fields via email to {$school->email}"
                );
                $emailStatusMsg = " Shared via email to {$school->email}.";
            } catch (Throwable $e) {
                Log::error('Failed to email shared candidate details to school', [
                    'request_id' => $freshRequest->id,
                    'school_email' => $school->email,
                    'error' => $e->getMessage(),
                ]);
                $emailStatusMsg = ' (Warning: Email dispatch failed — check mail logs.)';
            }
        }

        if ($school) {
            try {
                $school->notify(new SchoolProfileAccessReviewed($freshRequest->fresh(), $candidateRef));
            } catch (Throwable $e) {
                Log::warning('Failed notifying school on access approval', ['request_id' => $freshRequest->id, 'error' => $e->getMessage()]);
            }
        }

        return redirect()
            ->route('admin.access-requests.show', $freshRequest->id)
            ->with('success', "Profile access updated to {$freshRequest->statusLabel()} for {$schoolName}.{$emailStatusMsg}");
    }

    public function bulkAction(Request $request)
    {
        abort_unless($this->accessService->isFeatureReady(), 503);

        $validated = $request->validate([
            'action' => 'required|in:approve,decline',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $requests = CandidateAccessRequest::with(['school.employerProfile', 'candidate.profile'])
            ->whereIn('id', $ids)
            ->get();

        if ($requests->isEmpty()) {
            return back()->with('warning', 'No matching access requests found.');
        }

        $action = $validated['action'];
        $processed = 0;

        foreach ($requests as $accessRequest) {
            $school = $accessRequest->school;
            $candidate = $accessRequest->candidate;
            $candidateRef = $candidate?->profile?->vpa_id ?: ($candidate?->name ?? ('Candidate #' . $accessRequest->candidate_user_id));

            if ($action === 'decline') {
                $reason = 'Bulk declined by Admin.';
                $accessRequest->update([
                    'status' => CandidateAccessRequest::STATUS_DECLINED,
                    'can_view_photo' => false,
                    'can_view_full_profile' => false,
                    'can_view_cv' => false,
                    'can_view_contact' => false,
                    'admin_notes' => $reason,
                    'reviewed_by' => auth()->id(),
                    'reviewed_at' => now(),
                ]);
                $this->accessService->recordAccessLog($accessRequest->fresh(), 'declined', auth()->id(), $reason);
            } else {
                $photo = (bool) $accessRequest->requested_photo;
                $fullProfile = (bool) $accessRequest->requested_full_profile;
                $cv = (bool) $accessRequest->requested_cv;
                $contact = (bool) $accessRequest->requested_contact;

                if (!$photo && !$fullProfile && !$cv && !$contact) {
                    $photo = $fullProfile = $cv = $contact = true;
                }

                $computedStatus = ($photo && $fullProfile && $cv && $contact)
                    ? CandidateAccessRequest::STATUS_APPROVED
                    : CandidateAccessRequest::STATUS_PARTIALLY_APPROVED;

                $accessRequest->update([
                    'status' => $computedStatus,
                    'can_view_photo' => $photo,
                    'can_view_full_profile' => $fullProfile,
                    'can_view_cv' => $cv,
                    'can_view_contact' => $contact,
                    'delivery_method' => CandidateAccessRequest::DELIVERY_DASHBOARD,
                    'reviewed_by' => auth()->id(),
                    'reviewed_at' => now(),
                ]);
                $this->accessService->recordAccessLog($accessRequest->fresh(), $computedStatus, auth()->id(), 'Bulk approved via Access Requests list.');
            }

            if ($school) {
                try {
                    $school->notify(new SchoolProfileAccessReviewed($accessRequest->fresh(), $candidateRef));
                } catch (Throwable $e) {
                    Log::warning('Failed notifying school during bulk access review', ['request_id' => $accessRequest->id, 'error' => $e->getMessage()]);
                }
            }
            $processed++;
        }

        $verb = $action === 'approve' ? 'approved' : 'declined';
        return back()->with('success', "{$processed} access request(s) {$verb} successfully.");
    }

    public function reviewJobAccess(Request $request, $id)
    {
        abort_unless(Schema::hasTable('candidate_job_access_requests'), 503);

        $validated = $request->validate([
            'decision' => 'required|in:approve,decline',
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $jobAccess = CandidateJobAccessRequest::with(['candidate', 'jobPost'])->findOrFail($id);
        $newStatus = $validated['decision'] === 'approve'
            ? CandidateJobAccessRequest::STATUS_APPROVED
            : CandidateJobAccessRequest::STATUS_DECLINED;

        $jobAccess->update([
            'status' => $newStatus,
            'admin_notes' => isset($validated['admin_notes']) ? trim((string) $validated['admin_notes']) : $jobAccess->admin_notes,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        $this->notifyCandidateOnJobAccessReview($jobAccess->fresh(['candidate', 'jobPost']));

        $label = $newStatus === CandidateJobAccessRequest::STATUS_APPROVED ? 'approved' : 'declined';

        return redirect()
            ->route('admin.access-requests.index', ['tab' => 'candidate'])
            ->with('success', "Job school access request {$label} for {$jobAccess->candidate?->name}.");
    }

    public function bulkJobAccessAction(Request $request)
    {
        abort_unless(Schema::hasTable('candidate_job_access_requests'), 503);

        $validated = $request->validate([
            'action' => 'required|in:approve,decline',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $items = CandidateJobAccessRequest::with(['candidate', 'jobPost'])->whereIn('id', $ids)->get();

        if ($items->isEmpty()) {
            return redirect()
                ->route('admin.access-requests.index', ['tab' => 'candidate'])
                ->with('warning', 'No matching job school access requests found.');
        }

        $newStatus = $validated['action'] === 'approve'
            ? CandidateJobAccessRequest::STATUS_APPROVED
            : CandidateJobAccessRequest::STATUS_DECLINED;

        $count = 0;
        foreach ($items as $item) {
            $item->update([
                'status' => $newStatus,
                'admin_notes' => $newStatus === CandidateJobAccessRequest::STATUS_DECLINED
                    ? 'Bulk declined by Admin.'
                    : ($item->admin_notes ?: 'Bulk approved by Admin.'),
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);
            $this->notifyCandidateOnJobAccessReview($item->fresh(['candidate', 'jobPost']));
            $count++;
        }

        $verb = $validated['action'] === 'approve' ? 'approved' : 'declined';

        return redirect()
            ->route('admin.access-requests.index', ['tab' => 'candidate'])
            ->with('success', "{$count} candidate job school access request(s) {$verb}.");
    }

    private function notifyCandidateOnJobAccessReview(CandidateJobAccessRequest $jobAccess): void
    {
        if (! $jobAccess->candidate) {
            return;
        }

        $job = $jobAccess->jobPost;
        $jobTitle = $job?->title ?? 'Job Post';
        $jobCode = $job?->job_code ?? ('#' . $jobAccess->job_post_id);
        $isApproved = $jobAccess->status === CandidateJobAccessRequest::STATUS_APPROVED;

        try {
            DB::table('notifications')->insert([
                'id' => Str::uuid()->toString(),
                'type' => 'App\Notifications\CandidateJobSchoolAccessReviewed',
                'notifiable_type' => 'App\Models\User',
                'notifiable_id' => $jobAccess->candidate_user_id,
                'data' => json_encode([
                    'title' => $isApproved ? 'School Details Unlocked' : 'School Access Request Declined',
                    'message' => $isApproved
                        ? "Admin approved your request to view school details for {$jobTitle} ({$jobCode})."
                        : "Your request to view school details for {$jobTitle} ({$jobCode}) was declined.",
                    'action_url' => $job ? route('jobs.show', $job->id, false) : route('jobs', [], false),
                    'job_id' => $jobAccess->job_post_id,
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Failed notifying candidate on job access review', ['id' => $jobAccess->id, 'error' => $e->getMessage()]);
        }
    }
}
