<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\JobPost;
use App\Models\State;
use App\Models\City;
use App\Models\Qualification;
use App\Models\Subject;
use Illuminate\Http\Request;

class JobController extends Controller
{
    public function showPostJobForm()
    {
        if (auth()->check() && auth()->user()->role === 'admin') {
            return redirect()->route('admin.jobs.create');
        }

        return redirect()->route('employer.jobs.create');
    }

    public function show(JobPost $job)
    {
        if ($job->status !== 'approved') {
            abort(404);
        }

        $user = auth()->user();
        $isUnlocked = $job->canUserViewProtectedDetails($user);
        $candidateEligible = (bool) ($user && $user->isCandidate() && $user->hasEligibleActiveRegistration());
        $accessStatus = ($user && $user->isCandidate()) ? $user->jobAccessRequestStatusFor($job) : null;
        $candidateStatus = ! $user ? 'guest' : ($isUnlocked ? 'unlocked' : ($candidateEligible ? 'access_request_required' : 'registration_pending'));

        // Fetch similar jobs (same category or latest approved jobs)
        $similarJobs = JobPost::with(['category', 'subject', 'state', 'city'])
            ->where('status', 'approved')
            ->where('id', '!=', $job->id)
            ->when($job->category_id, function($q) use ($job) {
                $q->where('category_id', $job->category_id);
            })
            ->latest()
            ->take(4)
            ->get();

        if ($similarJobs->count() < 2) {
            $similarJobs = JobPost::with(['category', 'subject', 'state', 'city'])
                ->where('status', 'approved')
                ->where('id', '!=', $job->id)
                ->latest()
                ->take(4)
                ->get();
        }
        
        return view('jobs.show', compact('job', 'isUnlocked', 'candidateStatus', 'candidateEligible', 'accessStatus', 'similarJobs'));
    }

    public function checkSchoolAccess(JobPost $job)
    {
        $user = auth()->user();
        $isUnlocked = $job->canUserViewProtectedDetails($user);
        $candidateEligible = (bool) ($user && $user->isCandidate() && $user->hasEligibleActiveRegistration());
        $accessStatus = ($user && $user->isCandidate()) ? $user->jobAccessRequestStatusFor($job) : null;
        $isExpired = (bool) ($user && $user->profile && $user->profile->has_paid_plan && $user->profile->is_plan_expired);
        $candidateStatus = ! $user ? 'guest' : ($isUnlocked ? 'unlocked' : ($candidateEligible ? 'access_request_required' : ($isExpired ? 'plan_expired' : 'registration_pending')));

        return response()->json([
            'authenticated' => (bool) $user,
            'is_unlocked' => $isUnlocked,
            'can_view' => $isUnlocked,
            'eligible' => $candidateEligible,
            'is_expired' => $isExpired,
            'access_status' => $accessStatus,
            'status' => $candidateStatus,
            'wizard_url' => route('candidate.wizard'),
            'renew_url' => route('candidate.payment.show', ['type' => 'renewal']),
            'school' => $isUnlocked ? [
                'name' => $job->school_name,
                'city' => $job->city?->name,
                'state' => $job->state?->name,
                'image' => $job->getMaskedSchoolImage($user),
            ] : null
        ]);
    }

    public function requestSchoolAccess(Request $request, JobPost $job)
    {
        if ($job->status !== 'approved') {
            abort(404);
        }

        $user = auth()->user();
        if (! $user || ! $user->isCandidate()) {
            $msg = 'Only registered candidates can request school details access.';
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 403)
                : back()->with('error', $msg);
        }

        $profile = $user->profile;
        if (! $user->hasEligibleActiveRegistration()) {
            if ($profile && $profile->has_paid_plan && $profile->is_plan_expired) {
                $msg = $profile->is_quota_exhausted
                    ? 'You have exhausted your plan application quota. Please renew your plan before requesting access.'
                    : 'Your plan has expired. Please renew your plan before requesting school details.';
                $redirectUrl = route('candidate.payment.show', ['type' => 'renewal']);
            } else {
                $msg = 'Please complete your profile, agreement, and registration payment to request school details.';
                $redirectUrl = route('candidate.wizard');
            }

            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg, 'redirect' => $redirectUrl], 403)
                : redirect($redirectUrl)->with('warning', $msg);
        }

        $validated = $request->validate([
            'candidate_note' => 'nullable|string|max:500',
        ]);

        if (! \Illuminate\Support\Facades\Schema::hasTable('candidate_job_access_requests')) {
            $msg = 'Access request table is not migrated yet. Please contact administrator.';
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 503)
                : back()->with('error', $msg);
        }

        $existing = \App\Models\CandidateJobAccessRequest::where('candidate_user_id', $user->id)
            ->where('job_post_id', $job->id)
            ->first();

        if ($existing) {
            if ($existing->status === \App\Models\CandidateJobAccessRequest::STATUS_APPROVED) {
                $msg = 'School details for this job are already approved for your account.';
                return $request->expectsJson()
                    ? response()->json(['success' => true, 'status' => 'approved', 'message' => $msg])
                    : back()->with('success', $msg);
            }

            if ($existing->status === \App\Models\CandidateJobAccessRequest::STATUS_DECLINED) {
                $msg = 'Your earlier access request for this job was declined by Admin.';
                return $request->expectsJson()
                    ? response()->json(['success' => false, 'status' => 'declined', 'message' => $msg], 422)
                    : back()->with('error', $msg);
            }

            $msg = 'You have already requested school access for this job. Please wait for Admin approval.';
            return $request->expectsJson()
                ? response()->json(['success' => true, 'status' => 'pending', 'message' => $msg])
                : back()->with('success', $msg);
        }

        \App\Models\CandidateJobAccessRequest::create([
            'candidate_user_id' => $user->id,
            'job_post_id' => $job->id,
            'status' => \App\Models\CandidateJobAccessRequest::STATUS_PENDING,
            'candidate_note' => isset($validated['candidate_note']) ? trim((string) $validated['candidate_note']) : null,
        ]);

        $user->clearJobAccessCache();

        try {
            $admins = \App\Models\User::where('role', 'admin')->get();
            foreach ($admins as $adminUser) {
                \Illuminate\Support\Facades\DB::table('notifications')->insert([
                    'id' => \Illuminate\Support\Str::uuid()->toString(),
                    'type' => 'App\Notifications\CandidateJobSchoolAccessRequested',
                    'notifiable_type' => 'App\Models\User',
                    'notifiable_id' => $adminUser->id,
                    'data' => json_encode([
                        'title' => 'Candidate Requested Job School Access',
                        'message' => "{$user->name} (" . ($profile?->vpa_id ?: "#{$user->id}") . ") requested school details for {$job->title} ({$job->job_code}).",
                        'action_url' => route('admin.access-requests.index', ['tab' => 'candidate'], false),
                        'job_id' => $job->id,
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Failed notifying admin on candidate job access request: ' . $e->getMessage());
        }

        $msg = 'School details request sent! Admin will review and unlock it for you shortly.';
        return $request->expectsJson()
            ? response()->json(['success' => true, 'status' => 'pending', 'message' => $msg])
            : back()->with('success', $msg);
    }

    public function storeJobQuery(Request $request)
    {
        $request->validate([
            'school_name' => 'nullable|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:15',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'category_id' => 'required|exists:categories,id',
            'subject_id' => 'required|exists:subjects,id',
            'specialization_id' => 'nullable|exists:specializations,id',
            'qualification_id' => 'required|exists:qualifications,id',
            'state_id' => 'required|exists:states,id',
            'city_id' => 'required|exists:cities,id',
            'salary_range' => 'nullable|string|max:255',
        ]);

        $job = JobPost::create([
            'user_id' => auth()->check() && auth()->user()->role === 'employer' ? auth()->id() : null,
            'school_name' => $request->school_name,
            'contact_person' => $request->contact_person,
            'email' => $request->email,
            'phone' => $request->phone,
            'title' => $request->title,
            'description' => $request->description,
            'category_id' => $request->category_id,
            'subject_id' => $request->subject_id,
            'specialization_id' => $request->specialization_id,
            'qualification_id' => $request->qualification_id,
            'state_id' => $request->state_id,
            'city_id' => $request->city_id,
            'salary_range' => $request->salary_range,
            'status' => 'pending',
        ]);

        // Send Email to Employer
        if ($job->email) {
            try {
                \Illuminate\Support\Facades\Mail::to($job->email)->send(new \App\Mail\JobSubmittedForApprovalMail($job));
            } catch (\Exception $e) {
                \Log::error('Failed to send job submitted email to employer: ' . $e->getMessage());
            }
        }

        // Notify Admin
        $adminUser = \App\Models\User::where('role', 'admin')->first();
        if ($adminUser) {
            \Illuminate\Support\Facades\DB::table('notifications')->insert([
                'id' => \Illuminate\Support\Str::uuid(),
                'type' => 'App\Notifications\NewJobPosted',
                'notifiable_type' => 'App\Models\User',
                'notifiable_id' => $adminUser->id,
                'data' => json_encode([
                    'title' => 'New Job Posted',
                    'message' => $request->school_name . ' has posted a new job vacancy: ' . $request->title . '.',
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()->back()->with('success', 'Your job requirement has been submitted successfully. Our team will review and approve it shortly.');
    }
}
