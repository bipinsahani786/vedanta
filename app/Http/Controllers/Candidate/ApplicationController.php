<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobPost;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    private function ensureRegistrationComplete()
    {
        $profile = auth()->user()->profile;

        // 1. Agreement Signature Check
        $hasSigned = $profile && (
            $profile->is_agreement_signed ||
            ! empty($profile->signature_data) ||
            ! empty($profile->signature_date_time) ||
            ! empty($profile->agreement_signed_at) ||
            ! empty($profile->agreement_pdf_path) ||
            $profile->is_manual_agreement
        );

        if (! $hasSigned) {
            $step = ($profile && $profile->is_terms_agreed) ? 2 : 1;
            return redirect()->route('candidate.wizard', ['step' => $step])
                ->with('warning', 'Please review and digitally sign the placement agreement before applying for jobs.');
        }

        // 2. Payment / Fee Check
        if (! $profile->initial_fee_paid && ! $profile->is_fee_paid && ($profile->paid_amount ?? 0) < 500) {
            return redirect()->route('candidate.wizard', ['step' => 3])
                ->with('info', 'Please activate your registration plan to unlock and submit job applications.');
        }

        // 3. Profile Complete (100%) Check — always required before applying even after agreement & payment
        if (! $profile || ! $profile->hasCompletedProfileDetails()) {
            return redirect()->route('candidate.wizard', ['step' => 4])
                ->with('error', 'Please complete your profile details 100% first before applying for jobs.');
        }

        return null;
    }

    public function index()
    {
        if ($redirect = $this->ensureRegistrationComplete()) return $redirect;

        $applications = JobApplication::with(['jobPost.category', 'jobPost.city', 'jobPost.state'])
            ->where('candidate_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('candidate.applications.index', compact('applications'));
    }

    public function available()
    {
        if ($redirect = $this->ensureRegistrationComplete()) return $redirect;

        $user = auth()->user();
        $profile = $user->profile;

        // Get approved jobs accepting applications
        $jobs = JobPost::with(['category', 'subject', 'city', 'state', 'qualification'])
            ->acceptingApplications()
            ->whereDoesntHave('applications', function ($query) use ($user) {
                $query->where('candidate_id', $user->id);
            })
            ->get();

        // Calculate match scores
        $matchedJobs = $jobs->map(function ($job) use ($profile) {
            $score = 0;
            
            // Subject match is most important (40%)
            if ($job->subject_id == $profile->subject_id) $score += 40;
            
            // Category match (30%)
            if ($job->category_id == $profile->category_id) $score += 30;
            
            // Qualification match (20%)
            if ($job->qualification_id == $profile->highest_qualification_id) $score += 20;
            
            // Location match (10%)
            if ($job->city_id == $profile->preferred_city_id) $score += 10;
            elseif ($job->state_id == $profile->preferred_state_id) $score += 5;
            
            $job->match_score = $score;
            return $job;
        })->sortByDesc('match_score')->values();

        return view('candidate.applications.available', compact('matchedJobs'));
    }

    public function apply(Request $request, JobPost $job)
    {
        if (!$job->acceptsApplications()) {
            $meta = $job->vacancyStatusMeta();
            return back()->with('error', $meta['notice'] ?? 'Applications are currently closed for this vacancy.');
        }

        if ($redirect = $this->ensureRegistrationComplete()) return $redirect;

        $user = auth()->user();
        $profile = $user->profile;

        // Calculate score again for saving
        $score = 0;
        if ($job->subject_id == $profile->subject_id) $score += 40;
        if ($job->category_id == $profile->category_id) $score += 30;
        if ($job->qualification_id == $profile->highest_qualification_id) $score += 20;
        if ($job->city_id == $profile->preferred_city_id) $score += 10;
        elseif ($job->state_id == $profile->preferred_state_id) $score += 5;

        // Prevent duplicate application
        if (JobApplication::where('job_post_id', $job->id)->where('candidate_id', $user->id)->exists()) {
            return back()->with('error', 'You have already applied for this job.');
        }

        // Check if candidate is already hired (Plan Ended) in the current plan cycle
        if (JobApplication::where('candidate_id', $user->id)
            ->where('status', 'hired')
            ->where('created_at', '>=', $profile->plan_started_at ?? $profile->created_at)
            ->exists()) {
            return back()->with('error', 'Congratulations on being selected! Your current plan has successfully ended. You cannot apply for new jobs at this time.');
        }

        // Date expiry or application limit check
        if ($profile->is_quota_exhausted) {
            return back()->with('error', 'You have reached your maximum allowed applications for your current plan. Please renew your plan to apply.');
        }

        if ($profile->is_plan_date_expired) {
            return back()->with('error', 'Your current membership plan has expired. Please renew your plan to continue applying.');
        }

        if ($profile->used_applications >= $profile->total_allowed_applications) {
            return back()->with('error', 'You have reached your maximum allowed applications for your current plan.');
        }

        JobApplication::create([
            'job_post_id' => $job->id,
            'candidate_id' => $user->id,
            'status' => 'applied',
            'match_score' => $score
        ]);

        $profile->increment('used_applications');

        // Send Application Submitted confirmation email to Candidate (mask hidden school name unless approved)
        \App\Services\CandidateLifecycleMailService::send($user, 'Application Submitted', [
            'job_title' => $job->title,
            'school_name' => $user->canViewJobProtectedDetails($job)
                ? ($job->school_name ?? 'Partner Educational Institution')
                : 'Partner Educational Institution (Details Shared Upon Approval)',
        ]);

        // Check if they need a warning (1 remaining)
        $remaining = $profile->total_allowed_applications - $profile->used_applications;
        if ($remaining === 1) {
            // DB Notification
            \Illuminate\Support\Facades\DB::table('notifications')->insert([
                'id' => \Illuminate\Support\Str::uuid(),
                'type' => 'App\Notifications\RegistrationExpiryWarning',
                'notifiable_type' => 'App\Models\User',
                'notifiable_id' => $user->id,
                'data' => json_encode([
                    'title' => 'Almost Out of Applications!',
                    'message' => 'You only have 1 application remaining on your current plan.',
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Email Notification
            \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\RegistrationExpiryMail($user, $remaining));
        }

        // Notify Admin of new application
        $adminUser = \App\Models\User::where('role', 'admin')->first();
        if ($adminUser) {
            \Illuminate\Support\Facades\DB::table('notifications')->insert([
                'id' => \Illuminate\Support\Str::uuid(),
                'type' => 'App\Notifications\NewJobApplication',
                'notifiable_type' => 'App\Models\User',
                'notifiable_id' => $adminUser->id,
                'data' => json_encode([
                    'title' => 'New Job Application',
                    'message' => $user->name . ' has applied for ' . $job->title . ' at ' . $job->school_name . '.',
                    'candidate_id' => $user->id,
                    'job_id' => $job->id
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()->route('candidate.applications.index')->with('success', 'Application submitted successfully.');
    }
}
