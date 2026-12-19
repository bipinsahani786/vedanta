<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\ApplicationForwarded;

class ApplicationController extends Controller
{
    public function index(Request $request)
    {
        $query = JobApplication::with(['candidate', 'jobPost.user']);

        if ($search = \App\Support\AdminSearchHelper::term($request->input('search'))) {
            $query->where(function ($outer) use ($search) {
                $outer->where('status', 'like', "%{$search}%")
                    ->orWhere('remarks', 'like', "%{$search}%")
                    ->orWhereHas('candidate', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                        \App\Support\AdminSearchHelper::orWherePhoneLike($q, 'phone', $search);
                        $q->orWhereHas('profile', function ($pq) use ($search) {
                            $pq->where('vpa_id', 'like', "%{$search}%")
                                ->orWhere('agreement_id', 'like', "%{$search}%");
                        });
                        if ($numId = \App\Support\AdminSearchHelper::extractNumericId($search)) {
                            $q->orWhere('users.id', $numId);
                        }
                    })
                    ->orWhereHas('jobPost', function ($q) use ($search) {
                        $q->where('title', 'like', "%{$search}%")
                            ->orWhere('school_name', 'like', "%{$search}%")
                            ->orWhere('contact_person', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhereHas('city', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('state', fn ($s) => $s->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('subject', fn ($sub) => $sub->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('category', fn ($cat) => $cat->where('name', 'like', "%{$search}%"));
                        \App\Support\AdminSearchHelper::orWherePhoneLike($q, 'phone', $search);
                        $jobIds = \App\Support\AdminSearchHelper::extractJobIds($search);
                        if (! empty($jobIds)) {
                            $q->orWhereIn('job_posts.id', $jobIds);
                        }
                    });
            });
        }

        // Analytics based on base query (before status filter)
        $baseQuery = clone $query;
        $stats = [
            'total' => (clone $baseQuery)->count(),
            'applied' => (clone $baseQuery)->where('status', 'applied')->count(),
            'interviewed' => (clone $baseQuery)->where('status', 'interviewed')->count(),
            'shortlisted' => (clone $baseQuery)->where('status', 'shortlisted')->count(),
            'hold' => (clone $baseQuery)->where('status', 'hold')->count(),
            'hired' => (clone $baseQuery)->where('status', 'hired')->count(),
            'rejected' => (clone $baseQuery)->where('status', 'rejected')->count(),
        ];

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $applications = $query->latest()->paginate(15)->withQueryString();

        return view('admin.applications.index', compact('applications', 'stats'));
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:applied,interviewed,shortlisted,hired,rejected,hold',
            'remarks' => 'nullable|string',
            'interview_date' => 'nullable|date',
            'interview_link' => 'nullable|string|max:255',
        ]);

        $application = JobApplication::with(['candidate', 'jobPost.user'])->findOrFail($id);

        $this->applyApplicationStatusUpdate(
            $application,
            $request->status,
            $request->has('remarks') ? $request->remarks : null,
            $request->input('interview_date'),
            $request->input('interview_link'),
            $request->has('remarks')
        );

        return back()->with('success', 'Application status updated successfully.');
    }

    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:applied,interviewed,shortlisted,hold,hired,rejected,delete',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $applications = JobApplication::with(['candidate', 'jobPost.user'])->whereIn('id', $ids)->get();
        if ($applications->isEmpty()) {
            return back()->with('warning', 'No matching applications found.');
        }

        $action = $validated['action'];
        $count = $applications->count();

        if ($action === 'delete') {
            foreach ($applications as $app) {
                $app->delete();
            }
            return back()->with('success', "{$count} application(s) deleted successfully.");
        }

        @set_time_limit(180);
        foreach ($applications as $application) {
            $this->applyApplicationStatusUpdate($application, $action);
        }

        $statusLabels = [
            'applied' => 'New (Applied)',
            'interviewed' => 'Shortlisted (Scheduled Interview)',
            'shortlisted' => 'Forwarded to School',
            'hold' => 'On Hold',
            'hired' => 'Selected (Hired)',
            'rejected' => 'Rejected',
        ];
        $label = $statusLabels[$action] ?? ucfirst($action);

        return back()->with('success', "{$count} application(s) updated to {$label} successfully.");
    }

    private function applyApplicationStatusUpdate(
        JobApplication $application,
        string $status,
        ?string $remarks = null,
        ?string $interviewDate = null,
        ?string $interviewLink = null,
        bool $hasRemarksInput = false
    ): void {
        $oldStatus = $application->status;
        $application->status = $status;

        if ($hasRemarksInput) {
            $application->remarks = $remarks;
        }

        $isNewSchedule = false;
        $isRescheduled = false;
        if (!empty($interviewDate)) {
            $formattedNewDate = \Carbon\Carbon::parse($interviewDate)->format('Y-m-d H:i');
            $formattedOldDate = $application->interview_date ? $application->interview_date->format('Y-m-d H:i') : null;
            if ($formattedOldDate === null) {
                $isNewSchedule = true;
            } elseif ($formattedOldDate !== $formattedNewDate) {
                $isRescheduled = true;
            }
            $application->interview_date = $interviewDate;
            $application->interview_link = $interviewLink;
        } elseif ($status === 'applied') {
            $application->interview_date = null;
            $application->interview_link = null;
        }

        if ($status === 'shortlisted' && $oldStatus !== 'shortlisted') {
            $application->is_forwarded = true;
            try {
                if ($application->candidate?->email) {
                    Mail::to($application->candidate->email)->send(new ApplicationForwarded($application));
                }
                $employerEmail = $application->jobPost?->user?->email ?? $application->jobPost?->email;
                if ($employerEmail) {
                    Mail::to($employerEmail)->send(new \App\Mail\CandidateForwardedMail($application));
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Application shortlist mail failed: ' . $e->getMessage());
            }
        } elseif ($status !== $oldStatus && ! ($status === 'interviewed' && ($isNewSchedule || $isRescheduled))) {
            try {
                if ($application->candidate?->email) {
                    Mail::to($application->candidate->email)->send(new \App\Mail\ApplicationStatusMail($application));
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Application status mail failed: ' . $e->getMessage());
            }
        }

        if ($status !== $oldStatus && $application->jobPost) {
            $statusTextMap = [
                'applied' => 'marked as applied',
                'interviewed' => 'shortlisted (scheduled interview)',
                'shortlisted' => 'forwarded to school',
                'hold' => 'placed on hold',
                'hired' => 'marked as hired',
                'rejected' => 'marked as rejected',
            ];
            $statusText = $statusTextMap[$status] ?? ('now ' . $status);
            \Illuminate\Support\Facades\DB::table('notifications')->insert([
                'id' => \Illuminate\Support\Str::uuid(),
                'type' => 'App\Notifications\ApplicationStatusUpdated',
                'notifiable_type' => 'App\Models\User',
                'notifiable_id' => $application->candidate_id,
                'data' => json_encode([
                    'title' => 'Application Update',
                    'message' => 'Your application for ' . $application->jobPost->title . ' is ' . $statusText . '.',
                    'application_id' => $application->id
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $application->save();

        if ($isNewSchedule && $application->candidate && $application->jobPost) {
            \App\Services\CandidateLifecycleMailService::send($application->candidate, 'Interview Scheduled', [
                'job_title' => $application->jobPost->title,
                'school_name' => $application->jobPost->school_name ?? 'Partner Educational Institution',
                'interview_date' => \Carbon\Carbon::parse($application->interview_date)->format('l, F j, Y \a\t g:i A'),
                'interview_link' => $application->interview_link ?? route('candidate.applications.index'),
                'remarks' => $application->remarks ?? 'Please be prepared and join 10 minutes early.',
            ]);
        } elseif ($isRescheduled && $application->candidate && $application->jobPost) {
            \App\Services\CandidateLifecycleMailService::send($application->candidate, 'Interview Rescheduled', [
                'job_title' => $application->jobPost->title,
                'school_name' => $application->jobPost->school_name ?? 'Partner Educational Institution',
                'interview_date' => \Carbon\Carbon::parse($application->interview_date)->format('l, F j, Y \a\t g:i A'),
                'interview_link' => $application->interview_link ?? route('candidate.applications.index'),
                'remarks' => $application->remarks ?? 'Updated schedule details.',
            ]);
        }

        if ($application->candidate) {
            if ($status === 'hired') {
                \App\Services\ReferralService::advanceStage($application->candidate, 'selected');
            } elseif ($application->interview_date || in_array($status, ['interviewed', 'shortlisted'], true)) {
                \App\Services\ReferralService::advanceStage($application->candidate, 'interview_scheduled');
            }

            $wa = app(\App\Services\KrayaWhatsAppService::class);
            $waCandidate = $application->candidate;
            $waEvent = null;
            if ($isNewSchedule || $isRescheduled) {
                $waEvent = 'interview_scheduled';
            } elseif ($status !== $oldStatus) {
                $waEvent = match ($status) {
                    'shortlisted' => 'application_shortlisted',
                    'interviewed' => 'interview_scheduled',
                    'hold' => 'application_hold',
                    'hired' => 'application_selected',
                    'rejected' => 'application_rejected',
                    default => null,
                };
            }

            if ($waEvent !== null) {
                $wa->sendEventTemplate(
                    $waEvent,
                    $waCandidate->phone,
                    $waCandidate->name,
                    [$wa->firstName($waCandidate->name, 'Candidate')],
                    $waCandidate->id,
                    auth()->id()
                );
            }

            $krayaStage = null;
            if ($isNewSchedule || $isRescheduled) {
                $krayaStage = 'Interview scheduled';
            } elseif ($status !== $oldStatus) {
                $krayaStage = match ($status) {
                    'shortlisted' => 'Forwarded to school',
                    'interviewed' => 'Interview scheduled',
                    'hold' => 'Application on hold',
                    'hired' => 'Hired',
                    'rejected' => 'rejected',
                    default => null,
                };
            }
            if ($krayaStage !== null) {
                app(\App\Services\KrayaService::class)->syncStage($waCandidate, $krayaStage, 'Application Status Update');
            }
        }
    }

    public function destroy($id)
    {
        $application = JobApplication::findOrFail($id);
        $application->delete();

        return redirect()->route('admin.applications.index')->with('success', 'Application deleted successfully.');
    }

    public function shareReview($id)
    {
        $application = JobApplication::with(['candidate', 'jobPost'])->findOrFail($id);

        if (!$application->remarks) {
            return back()->with('error', 'Cannot share review because there are no remarks for this application.');
        }

        \Illuminate\Support\Facades\Mail::to($application->candidate->email)->send(new \App\Mail\InterviewReviewMail($application));

        return back()->with('success', 'Interview review shared successfully with the candidate.');
    }
}
