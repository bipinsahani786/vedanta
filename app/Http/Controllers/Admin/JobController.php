<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmployerProfile;
use App\Models\JobPost;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Str;

class JobController extends Controller
{
    public function index(Request $request)
    {
        $query = JobPost::with(['category', 'subject', 'state', 'city', 'qualification']);

        // Search across all job attributes & relations
        $hasSearch = false;
        if ($search = \App\Support\AdminSearchHelper::term($request->input('search'))) {
            $hasSearch = true;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('school_name', 'like', "%{$search}%")
                    ->orWhere('contact_person', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('salary_range', 'like', "%{$search}%")
                    ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('subject', fn ($sq) => $sq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('qualification', fn ($qq) => $qq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('city', fn ($cty) => $cty->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('state', fn ($st) => $st->where('name', 'like', "%{$search}%"));

                \App\Support\AdminSearchHelper::orWherePhoneLike($q, 'phone', $search);

                $jobIds = \App\Support\AdminSearchHelper::extractJobIds($search);
                if (! empty($jobIds)) {
                    $q->orWhereIn('job_posts.id', $jobIds);
                }
            });
        }

        // Analytics based on base query (before status filter)
        $baseQuery = clone $query;
        $stats = [
            'total' => (clone $baseQuery)->count(),
            'live' => (clone $baseQuery)->where('status', 'approved')->count(),
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'rejected' => (clone $baseQuery)->where('status', 'rejected')->count(),
        ];

        $approvedBase = (clone $baseQuery)->where('status', 'approved');
        $vacancyStats = [
            JobPost::VACANCY_STATUS_LIVE => (clone $approvedBase)->where(function ($q) {
                $q->where('vacancy_status', JobPost::VACANCY_STATUS_LIVE)->orWhereNull('vacancy_status');
            })->count(),
            JobPost::VACANCY_STATUS_UNDER_REVIEW => (clone $approvedBase)->where('vacancy_status', JobPost::VACANCY_STATUS_UNDER_REVIEW)->count(),
            JobPost::VACANCY_STATUS_INTERVIEW_ONGOING => (clone $approvedBase)->where('vacancy_status', JobPost::VACANCY_STATUS_INTERVIEW_ONGOING)->count(),
            JobPost::VACANCY_STATUS_ON_HOLD => (clone $approvedBase)->where('vacancy_status', JobPost::VACANCY_STATUS_ON_HOLD)->count(),
            JobPost::VACANCY_STATUS_HIRED_FILLED => (clone $approvedBase)->where('vacancy_status', JobPost::VACANCY_STATUS_HIRED_FILLED)->count(),
        ];

        // Vacancy Status Filter (applies to approved/filtered listings)
        $vacancyStatusFilter = $request->input('vacancy_status');
        $hasValidVacancyFilter = $vacancyStatusFilter && array_key_exists($vacancyStatusFilter, JobPost::vacancyStatusCatalog());

        // Status Filter
        $status = $request->input('status');
        if ($status) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        } elseif (! $hasSearch) {
            // Default to live (approved) jobs when browsing without a search query
            $query->where('status', 'approved');
        }

        if ($hasValidVacancyFilter) {
            if ($vacancyStatusFilter === JobPost::VACANCY_STATUS_LIVE) {
                $query->where(function ($q) {
                    $q->where('vacancy_status', JobPost::VACANCY_STATUS_LIVE)->orWhereNull('vacancy_status');
                });
            } else {
                $query->where('vacancy_status', $vacancyStatusFilter);
            }
        }

        // Sorting
        $sortField = $request->input('sort_by', 'created_at');
        $sortDirection = $request->input('order', 'desc');
        
        $allowedFields = ['id', 'title', 'school_name', 'status', 'created_at'];
        if (in_array($sortField, $allowedFields)) {
            $query->orderBy($sortField, $sortDirection === 'asc' ? 'asc' : 'desc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $jobs = $query->paginate(15)->withQueryString();

        return view('admin.jobs.index', compact('jobs', 'stats', 'vacancyStats', 'vacancyStatusFilter', 'sortField', 'sortDirection'));
    }

    public function show(JobPost $job)
    {
        // Module 16: AI Shortlisting Engine logic (matching candidate profiles)
        $suggestedCandidates = clone $job->getSuggestedCandidates(10); // Use the logic from the JobPost model

        // Because the model logic maps to 'match_percentage' instead of 'match_score' 
        // and returns CandidateProfile objects rather than User objects, 
        // we'll map them so the view doesn't break.
        $suggestedCandidates = $suggestedCandidates->map(function ($candidate) {
            return (object) [
                'id' => $candidate->user->id,
                'name' => $candidate->user->name,
                'match_score' => $candidate->match_percentage,
                'matched_criteria' => $candidate->matched_criteria,
                'profile' => $candidate
            ];
        });

        $categories = \App\Models\Category::where('is_active', true)->get();
        $subjects = \App\Models\Subject::where('is_active', true)->get();
        $qualifications = \App\Models\Qualification::where('is_active', true)->get();
        $states = \App\Models\State::where('is_active', true)->get();
        $cities = \App\Models\City::where('is_active', true)->get();

        return view('admin.jobs.show', compact('job', 'suggestedCandidates', 'categories', 'subjects', 'qualifications', 'states', 'cities'));
    }

    public function approve(Request $request, JobPost $job)
    {
        $request->validate([
            'create_account' => 'boolean'
        ]);

        $result = $this->processSingleJobApproval($job, $request->has('create_account'));

        return redirect()->route('admin.jobs.index')->with('success', $result['message']);
    }

    public function bulkAction(Request $request)
    {
        $vacancyActionNames = array_map(
            fn (string $v) => 'vacancy_' . $v,
            array_column(JobPost::adminVacancyDropdownOptions(), 'value')
        );

        $validated = $request->validate([
            'action' => 'required|in:' . implode(',', array_merge(['approve', 'reject', 'delete'], $vacancyActionNames)),
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $jobs = JobPost::whereIn('id', $ids)->get();
        if ($jobs->isEmpty()) {
            return back()->with('warning', 'No matching jobs found.');
        }

        $action = $validated['action'];
        $count = $jobs->count();

        if (str_starts_with($action, 'vacancy_')) {
            $vacancyAction = substr($action, 8);
            $lastResult = null;
            foreach ($jobs as $job) {
                $lastResult = $this->applyVacancyStatusTransition($job, $vacancyAction);
            }
            $label = $lastResult['meta']['label'] ?? 'Updated';
            return back()->with('success', "{$count} vacancy/vacancies updated to {$label}.");
        }

        if ($action === 'approve') {
            @set_time_limit(180);
            foreach ($jobs as $job) {
                $this->processSingleJobApproval($job, true);
            }
            return back()->with('success', "{$count} job(s) approved successfully.");
        }

        if ($action === 'reject') {
            JobPost::whereIn('id', $jobs->pluck('id'))->update(['status' => 'rejected']);
            return back()->with('success', "{$count} job(s) rejected.");
        }

        foreach ($jobs as $job) {
            $job->delete();
        }
        return back()->with('success', "{$count} job(s) deleted successfully.");
    }

    public function updateVacancyStatus(Request $request, JobPost $job)
    {
        $allowedValues = array_column(JobPost::adminVacancyDropdownOptions(), 'value');

        $validated = $request->validate([
            'vacancy_status' => ['required', 'string', 'in:' . implode(',', $allowedValues)],
        ]);

        $result = $this->applyVacancyStatusTransition($job, $validated['vacancy_status']);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'job_id' => $job->id,
                'status' => $result['status'],
                'vacancy_status' => $result['vacancy_status'],
                'meta' => $result['meta'],
                'updated_at_human' => $job->vacancy_status_updated_at?->diffForHumans() ?? 'Just now',
                'message' => $result['message'],
            ]);
        }

        return back()->with('success', $result['message']);
    }

    /**
     * Apply a vacancy lifecycle status change (including Reopen Vacancy) consistently.
     *
     * @return array{status: string, vacancy_status: string, meta: array<string, mixed>, message: string}
     */
    private function applyVacancyStatusTransition(JobPost $job, string $action): array
    {
        if ($action === JobPost::VACANCY_ACTION_REOPEN) {
            $updates = [
                'vacancy_status' => JobPost::VACANCY_STATUS_LIVE,
                'vacancy_status_updated_at' => now(),
            ];
            if ($job->status !== 'approved') {
                $updates['status'] = 'approved';
            }
            $job->update($updates);
            $job->refresh();

            return [
                'status' => $job->status,
                'vacancy_status' => $job->resolvedVacancyStatus(),
                'meta' => $job->vacancyStatusMeta(),
                'message' => 'Vacancy reopened and set to Live / Active.',
            ];
        }

        $job->update([
            'vacancy_status' => $action,
            'vacancy_status_updated_at' => now(),
        ]);
        $job->refresh();
        $meta = $job->vacancyStatusMeta();

        return [
            'status' => $job->status,
            'vacancy_status' => $job->resolvedVacancyStatus(),
            'meta' => $meta,
            'message' => 'Vacancy status updated to ' . ($meta['label'] ?? ucfirst(str_replace('_', ' ', $action))) . '.',
        ];
    }

    /**
     * Approve a single job posting, notify matched candidates/employer, and optionally create an employer account.
     *
     * @return array{message: string}
     */
    private function processSingleJobApproval(JobPost $job, bool $createAccount = false): array
    {
        $job->update([
            'status' => 'approved',
            'vacancy_status' => $job->vacancy_status ?: JobPost::VACANCY_STATUS_LIVE,
            'vacancy_status_updated_at' => $job->vacancy_status_updated_at ?? now(),
        ]);

        // Send Job Approved Email & DB Notification to Employer
        $employerEmail = $job->email ?? ($job->user ? $job->user->email : null);
        if ($employerEmail) {
            try {
                \Illuminate\Support\Facades\Mail::to($employerEmail)->send(new \App\Mail\JobApprovedMail($job));
            } catch (\Exception $e) {
                \Log::error('Failed to send Job Approved email to: ' . $employerEmail . '. Error: ' . $e->getMessage());
            }
        }

        $employerUserId = $job->user_id ?? ($job->user ? $job->user->id : null);
        if (!$employerUserId && $employerEmail) {
            $empUser = User::where('email', $employerEmail)->first();
            if ($empUser) {
                $employerUserId = $empUser->id;
            }
        }

        if ($employerUserId) {
            \Illuminate\Support\Facades\DB::table('notifications')->insert([
                'id' => Str::uuid(),
                'type' => 'App\Notifications\JobApproved',
                'notifiable_type' => 'App\Models\User',
                'notifiable_id' => $employerUserId,
                'data' => json_encode([
                    'title' => 'Job Query Approved',
                    'message' => 'Your job query for ' . $job->title . ' at ' . ($job->school_name ?? 'your institution') . ' has been approved and is now live.',
                    'job_id' => $job->id
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Smart Job Matching: Notify Candidates with similar subject/location/category
        $suggestedCandidates = $job->getSuggestedCandidates(50);

        foreach ($suggestedCandidates as $candidateProfile) {
            if ($candidateProfile->match_percentage < 80 || !in_array('subject', $candidateProfile->matched_criteria) || !in_array('category', $candidateProfile->matched_criteria)) {
                continue;
            }

            $candidate = $candidateProfile->user;

            if ($candidate) {
                \Illuminate\Support\Facades\DB::table('notifications')->insert([
                    'id' => Str::uuid(),
                    'type' => 'App\Notifications\JobMatched',
                    'notifiable_type' => 'App\Models\User',
                    'notifiable_id' => $candidate->id,
                    'data' => json_encode([
                        'title' => 'New Matching Job: ' . $job->title,
                        'message' => 'A new job for ' . $job->title . ' matches your profile (' . $candidateProfile->match_percentage . '% match).',
                        'job_id' => $job->id
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                try {
                    \Illuminate\Support\Facades\Mail::to($candidate->email)->send(new \App\Mail\CandidateJobMatchNotification($job, $candidateProfile->match_percentage));
                } catch (\Exception $e) {
                    \Log::error('Failed to send Job Match email to: ' . $candidate->email . '. Error: ' . $e->getMessage());
                }
            }
        }

        if ($createAccount && is_null($job->user_id)) {
            $existingUser = User::where('email', $job->email)->orWhere('phone', $job->phone)->first();

            if (!$existingUser) {
                $password = Str::random(8);

                $user = User::create([
                    'name' => $job->contact_person,
                    'email' => $job->email,
                    'phone' => $job->phone,
                    'role' => 'employer',
                    'password' => Hash::make($password),
                ]);

                $job->update(['user_id' => $user->id]);

                event(new \Illuminate\Auth\Events\Registered($user));
                try {
                    \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\SchoolAccountCreatedMail($user, $password));
                } catch (\Exception $e) {
                    \Log::error('Failed to send School Account Created email to: ' . $user->email . '. Error: ' . $e->getMessage());
                }

                return ['message' => "Job approved and employer account created. Temporary password is: $password"];
            } else {
                $job->update(['user_id' => $existingUser->id]);
                return ['message' => 'Job approved and linked to existing user.'];
            }
        }

        return ['message' => 'Job has been approved successfully.'];
    }

    public function reject(Request $request, JobPost $job)
    {
        $job->update([
            'status' => 'rejected'
        ]);

        return redirect()->route('admin.jobs.index')->with('success', 'Job has been rejected.');
    }

    public function create(Request $request)
    {
        $categories = \App\Models\Category::where('is_active', true)->get();
        $subjects = \App\Models\Subject::where('is_active', true)->get();
        $qualifications = \App\Models\Qualification::where('is_active', true)->get();
        $states = \App\Models\State::where('is_active', true)->get();

        $selectedStateId = old('state_id', $request->query('state_id'));
        $cities = $selectedStateId 
            ? \App\Models\City::where('state_id', $selectedStateId)->where('is_active', true)->get() 
            : collect();

        $schools = $this->getSavedSchools();
        $selectedSchoolId = old('school_user_id', $request->query('school_user_id'));

        return view('admin.jobs.create', compact('categories', 'subjects', 'qualifications', 'states', 'cities', 'schools', 'selectedSchoolId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'school_user_id' => 'nullable|integer|exists:users,id',
            'title' => 'required|string|max:255',
            'school_name' => 'nullable|string|max:255',
            'school_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'contact_person' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'category_id' => 'required|exists:categories,id',
            'subject_id' => 'required|exists:subjects,id',
            'qualification_id' => 'required|exists:qualifications,id',
            'experience' => 'nullable|string|max:100',
            'openings' => 'nullable|string|max:50',
            'state_id' => 'required|exists:states,id',
            'city_id' => 'required|exists:cities,id',
            'salary_mode' => 'required|in:range,starting_amount,maximum_amount,exact_amount',
            'salary_min' => 'nullable|numeric|min:0',
            'salary_max' => 'nullable|numeric|min:0',
            'salary_rate' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'status' => 'required|in:pending,approved,rejected',
            'retained_image' => 'nullable|string|max:255',
        ]);

        unset($validated['school_user_id'], $validated['retained_image']);

        if ($request->hasFile('school_image')) {
            $validated['school_image'] = $request->file('school_image')->store('schools', 'public');
        } elseif ($request->input('remove_school_image') !== '1' && $request->filled('retained_image')) {
            $validated['school_image'] = $request->input('retained_image');
        }

        $linkedSchool = $this->applySelectedSchoolData($request, $validated);
        if (!isset($validated['user_id'])) {
            $validated['user_id'] = auth()->id();
        }

        // Auto-generate formatted salary_range for backwards-compatibility
        $rate = $request->input('salary_rate', 'per month');
        $min = (float) $request->input('salary_min', 0);
        $max = (float) $request->input('salary_max', 0);
        $mode = $request->input('salary_mode', 'range');

        if ($mode === 'range' && $min > 0 && $max > 0) {
            $validated['salary_range'] = '₹' . number_format($min) . ' – ₹' . number_format($max) . ' ' . $rate;
        } elseif ($mode === 'starting_amount' && $min > 0) {
            $validated['salary_range'] = 'From ₹' . number_format($min) . ' ' . $rate;
        } elseif ($mode === 'maximum_amount' && $max > 0) {
            $validated['salary_range'] = 'Up to ₹' . number_format($max) . ' ' . $rate;
        } elseif ($mode === 'exact_amount' && $min > 0) {
            $validated['salary_range'] = '₹' . number_format($min) . ' ' . $rate;
        }

        $job = JobPost::create($validated);

        if ($job->status === 'approved') {
            try {
                $suggestedCandidates = $job->getSuggestedCandidates(50);
                foreach ($suggestedCandidates as $candidateProfile) {
                    if ($candidateProfile->match_percentage < 80 || !in_array('subject', $candidateProfile->matched_criteria) || !in_array('category', $candidateProfile->matched_criteria)) {
                        continue;
                    }

                    $candidate = $candidateProfile->user;
                    if ($candidate) {
                        \Illuminate\Support\Facades\DB::table('notifications')->insert([
                            'id' => Str::uuid(),
                            'type' => 'App\Notifications\JobMatched',
                            'notifiable_type' => 'App\Models\User',
                            'notifiable_id' => $candidate->id,
                            'data' => json_encode([
                                'title' => 'New Matching Job: ' . $job->title,
                                'message' => 'A new job for ' . $job->title . ' matches your profile (' . $candidateProfile->match_percentage . '% match).',
                                'job_id' => $job->id
                            ]),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        try {
                            \Illuminate\Support\Facades\Mail::to($candidate->email)->send(new \App\Mail\CandidateJobMatchNotification($job, $candidateProfile->match_percentage));
                        } catch (\Exception $e) {
                            \Log::error('Failed to send Job Match email to: ' . $candidate->email . '. Error: ' . $e->getMessage());
                        }
                    }
                }
            } catch (\Throwable $e) {
                \Log::warning('Auto matching candidates notification warning: ' . $e->getMessage());
            }
        }

        $action = $request->input('action', 'save');
        if ($action === 'save_and_add_another' || $request->has('add_another')) {
            $queryParams = [
                'school_user_id' => $linkedSchool?->id,
                'school_name' => $job->school_name,
                'contact_person' => $job->contact_person,
                'email' => $job->email,
                'phone' => $job->phone,
                'state_id' => $job->state_id,
                'city_id' => $job->city_id,
                'status' => $job->status,
            ];
            if ($job->school_image) {
                $queryParams['retained_image'] = $job->school_image;
            }

            return redirect()->route('admin.jobs.create', array_filter($queryParams, fn ($v) => $v !== null && $v !== ''))
                ->with('success', 'Job "' . $job->title . '" posted successfully! You can now add another job for ' . ($job->school_name ?: 'this institution') . '.')
                ->with('retained_school', $job->school_name ?: 'Same Institution');
        }

        return redirect()->route('admin.jobs.index')->with('success', 'Job posted successfully.');
    }

    public function edit(JobPost $job)
    {
        $categories = \App\Models\Category::where('is_active', true)->get();
        $subjects = \App\Models\Subject::where('is_active', true)->get();
        $qualifications = \App\Models\Qualification::where('is_active', true)->get();
        $states = \App\Models\State::where('is_active', true)->get();
        $cities = \App\Models\City::where('state_id', $job->state_id)->where('is_active', true)->get();

        $schools = $this->getSavedSchools();
        $selectedSchoolId = old('school_user_id', ($job->user && $job->user->role === 'employer') ? $job->user_id : null);

        return view('admin.jobs.edit', compact('job', 'categories', 'subjects', 'qualifications', 'states', 'cities', 'schools', 'selectedSchoolId'));
    }

    public function update(Request $request, JobPost $job)
    {
        $validated = $request->validate([
            'school_user_id' => 'nullable|integer|exists:users,id',
            'title' => 'required|string|max:255',
            'school_name' => 'nullable|string|max:255',
            'school_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'contact_person' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'category_id' => 'required|exists:categories,id',
            'subject_id' => 'required|exists:subjects,id',
            'qualification_id' => 'required|exists:qualifications,id',
            'experience' => 'nullable|string|max:100',
            'openings' => 'nullable|string|max:50',
            'state_id' => 'required|exists:states,id',
            'city_id' => 'required|exists:cities,id',
            'salary_mode' => 'required|in:range,starting_amount,maximum_amount,exact_amount',
            'salary_min' => 'nullable|numeric|min:0',
            'salary_max' => 'nullable|numeric|min:0',
            'salary_rate' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'retained_image' => 'nullable|string|max:255',
            'vacancy_status' => 'nullable|string|in:' . implode(',', array_column(JobPost::adminVacancyDropdownOptions(), 'value')),
        ]);

        $requestedVacancyAction = $validated['vacancy_status'] ?? null;
        unset($validated['school_user_id'], $validated['retained_image'], $validated['vacancy_status']);

        if ($request->hasFile('school_image')) {
            $validated['school_image'] = $request->file('school_image')->store('schools', 'public');
        } elseif ($request->input('remove_school_image') === '1') {
            $validated['school_image'] = null;
        } elseif ($request->filled('retained_image')) {
            $validated['school_image'] = $request->input('retained_image');
        }

        $this->applySelectedSchoolData($request, $validated, $job);

        // Auto-generate formatted salary_range for backwards-compatibility
        $rate = $request->input('salary_rate', 'per month');
        $min = (float) $request->input('salary_min', 0);
        $max = (float) $request->input('salary_max', 0);
        $mode = $request->input('salary_mode', 'range');

        if ($mode === 'range' && $min > 0 && $max > 0) {
            $validated['salary_range'] = '₹' . number_format($min) . ' – ₹' . number_format($max) . ' ' . $rate;
        } elseif ($mode === 'starting_amount' && $min > 0) {
            $validated['salary_range'] = 'From ₹' . number_format($min) . ' ' . $rate;
        } elseif ($mode === 'maximum_amount' && $max > 0) {
            $validated['salary_range'] = 'Up to ₹' . number_format($max) . ' ' . $rate;
        } elseif ($mode === 'exact_amount' && $min > 0) {
            $validated['salary_range'] = '₹' . number_format($min) . ' ' . $rate;
        }

        $job->update($validated);

        if ($requestedVacancyAction !== null) {
            $this->applyVacancyStatusTransition($job, $requestedVacancyAction);
        }

        return redirect()->route('admin.jobs.show', $job->id)->with('success', 'Job post updated successfully.');
    }

    public function destroy(JobPost $job)
    {
        $job->delete();
        return redirect()->route('admin.jobs.index')->with('success', 'Job deleted successfully.');
    }

    public function searchCandidates(Request $request, JobPost $job)
    {
        if ($request->input('audience') === 'matched') {
            $suggested = $job->getSuggestedCandidates(50);
            $suggested = $suggested->filter(function ($profile) {
                return $profile->match_percentage >= 80 && in_array('subject', $profile->matched_criteria) && in_array('category', $profile->matched_criteria);
            });
            
            $page = $request->input('page', 1);
            $perPage = 20;
            $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
                $suggested->forPage($page, $perPage)->values(),
                $suggested->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );

            $formatted = collect($paginator->items())->map(function($profile) {
                $user = $profile->user;
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'gender' => $user->profile?->gender ?? 'N/A',
                    'category' => $user->profile?->category?->name ?? 'N/A',
                    'subject' => $user->profile?->subject?->name ?? 'N/A',
                    'city' => $user->profile?->preferredCity?->name ?? 'N/A',
                ];
            });

            return response()->json([
                'data' => $formatted,
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem()
            ]);
        }

        $query = User::where('role', 'candidate')->with(['profile.category', 'profile.subject', 'profile.preferredCity']);

        if ($search = \App\Support\AdminSearchHelper::term($request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('profile', function ($pq) use ($search) {
                        $pq->where('vpa_id', 'like', "%{$search}%")
                            ->orWhere('agreement_id', 'like', "%{$search}%")
                            ->orWhere('current_school', 'like', "%{$search}%")
                            ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('subject', fn ($s) => $s->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('preferredCity', fn ($cty) => $cty->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('preferredState', fn ($st) => $st->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('highestQualification', fn ($ql) => $ql->where('name', 'like', "%{$search}%"));
                    });

                \App\Support\AdminSearchHelper::orWherePhoneLike($q, 'phone', $search);

                if ($numId = \App\Support\AdminSearchHelper::extractNumericId($search)) {
                    $q->orWhere('users.id', $numId);
                }
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->whereHas('profile', function($q) use ($categoryId) {
                $q->where('category_id', $categoryId);
            });
        }
        if ($subjectId = $request->input('subject_id')) {
            $query->whereHas('profile', function($q) use ($subjectId) {
                $q->where('subject_id', $subjectId);
            });
        }
        if ($qualificationId = $request->input('qualification_id')) {
            $query->whereHas('profile', function($q) use ($qualificationId) {
                $q->where('highest_qualification_id', $qualificationId);
            });
        }
        if ($stateId = $request->input('state_id')) {
            $query->whereHas('profile', function($q) use ($stateId) {
                $q->where('preferred_state_id', $stateId);
            });
        }
        if ($cityId = $request->input('city_id')) {
            $query->whereHas('profile', function($q) use ($cityId) {
                $q->where('preferred_city_id', $cityId);
            });
        }
        if ($gender = $request->input('gender')) {
            $query->whereHas('profile', function($q) use ($gender) {
                $q->where('gender', $gender);
            });
        }

        $candidates = $query->paginate(20);

        $formatted = $candidates->getCollection()->map(function($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'gender' => $user->profile?->gender ?? 'N/A',
                'category' => $user->profile?->category?->name ?? 'N/A',
                'subject' => $user->profile?->subject?->name ?? 'N/A',
                'city' => $user->profile?->preferredCity?->name ?? 'N/A',
            ];
        });

        $candidates->setCollection($formatted);

        return response()->json($candidates);
    }

    public function sendMessage(Request $request, JobPost $job)
    {
        $request->validate([
            'audience' => 'required|in:all,matched,manual',
            'candidate_ids' => 'required_if:audience,manual|array',
            'candidate_ids.*' => 'exists:users,id'
        ]);

        $audience = $request->input('audience');
        $candidates = collect();

        if ($audience === 'all') {
            $candidates = User::where('role', 'candidate')->get();
        } elseif ($audience === 'matched') {
            if ($request->has('candidate_ids')) {
                $candidates = User::whereIn('id', $request->input('candidate_ids'))->get();
            } else {
                $suggested = $job->getSuggestedCandidates(50);
                $suggested = $suggested->filter(function ($profile) {
                    return $profile->match_percentage >= 80 && in_array('subject', $profile->matched_criteria) && in_array('category', $profile->matched_criteria);
                });
                $candidates = $suggested->map(function ($profile) {
                    return $profile->user;
                })->filter();
            }
        } elseif ($audience === 'manual') {
            $candidates = User::whereIn('id', $request->input('candidate_ids'))->get();
        }

        $sentCount = 0;

        foreach ($candidates as $candidate) {
            if (!$candidate) continue;

            $matchScore = $audience === 'matched' ? 'AI Matched' : 'Manually Selected';

            // Insert Database Notification
            \Illuminate\Support\Facades\DB::table('notifications')->insert([
                'id' => Str::uuid(),
                'type' => 'App\Notifications\JobMatched',
                'notifiable_type' => 'App\Models\User',
                'notifiable_id' => $candidate->id,
                'data' => json_encode([
                    'title' => 'New Job Alert: ' . $job->title,
                    'message' => 'A new job opportunity for ' . $job->title . ' has been shared with you.',
                    'job_id' => $job->id
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Send Email Notification
            try {
                \Illuminate\Support\Facades\Mail::to($candidate->email)->send(new \App\Mail\CandidateJobMatchNotification($job, $matchScore));
                $sentCount++;
            } catch (\Exception $e) {
                \Log::error('Failed to send job match email to: ' . $candidate->email . '. Error: ' . $e->getMessage());
            }
        }

        return back()->with('success', "Notification sent successfully to {$sentCount} candidate(s).");
    }

    private function getSavedSchools(): array
    {
        return User::where('role', 'employer')
            ->with('employerProfile')
            ->get()
            ->sortBy(fn (User $u) => strtolower((string) ($u->employerProfile?->school_name ?: $u->name)))
            ->values()
            ->map(fn (User $u) => SchoolCrmController::formatSchoolPayload($u))
            ->all();
    }

    private function applySelectedSchoolData(Request $request, array &$validated, ?JobPost $existingJob = null): ?User
    {
        $schoolUserId = $request->input('school_user_id');
        if ($schoolUserId) {
            $schoolUser = User::where('role', 'employer')->with('employerProfile')->find($schoolUserId);
            if ($schoolUser) {
                $profile = $schoolUser->employerProfile;
                $validated['user_id'] = $schoolUser->id;

                if (empty($validated['school_name'])) {
                    $validated['school_name'] = $profile?->school_name ?: $schoolUser->name;
                }
                if (empty($validated['contact_person'])) {
                    $validated['contact_person'] = $profile?->contact_person ?: $schoolUser->name;
                }
                if (empty($validated['email'])) {
                    $validated['email'] = $schoolUser->email;
                }
                if (empty($validated['phone'])) {
                    $validated['phone'] = $schoolUser->phone;
                }
                if (empty($validated['school_image']) && $request->input('remove_school_image') !== '1' && !empty($profile?->logo_path)) {
                    $validated['school_image'] = $profile->logo_path;
                }

                // Persist any newly supplied fields back to EmployerProfile for reuse on future job posts
                if ($profile) {
                    $profileUpdates = [];
                    if (empty($profile->school_name) && !empty($validated['school_name'])) {
                        $profileUpdates['school_name'] = $validated['school_name'];
                    }
                    if (empty($profile->contact_person) && !empty($validated['contact_person'])) {
                        $profileUpdates['contact_person'] = $validated['contact_person'];
                    }
                    if (empty($profile->logo_path) && !empty($validated['school_image'])) {
                        $profileUpdates['logo_path'] = $validated['school_image'];
                    }
                    if (!empty($profileUpdates)) {
                        $profile->update($profileUpdates);
                    }
                } else {
                    EmployerProfile::create([
                        'user_id' => $schoolUser->id,
                        'school_name' => $validated['school_name'] ?: $schoolUser->name,
                        'contact_person' => $validated['contact_person'] ?: $schoolUser->name,
                        'logo_path' => $validated['school_image'] ?? null,
                    ]);
                }

                return $schoolUser;
            }
        }

        // Optional inline "save entered school details for future job posts" when no saved school was selected
        if (
            $request->boolean('save_as_new_school')
            && !empty($validated['school_name'])
            && !empty($validated['email'])
        ) {
            $emailLower = strtolower(trim((string) $validated['email']));
            $existingByEmail = User::where('email', $emailLower)->with('employerProfile')->first();
            if ($existingByEmail && $existingByEmail->role === 'employer') {
                $validated['user_id'] = $existingByEmail->id;

                return $existingByEmail;
            }

            if (!$existingByEmail) {
                $phoneVal = !empty($validated['phone']) ? trim((string) $validated['phone']) : null;
                $phoneTaken = $phoneVal !== null && User::where('phone', $phoneVal)->exists();
                if (!$phoneTaken) {
                    $created = SchoolCrmController::createSchoolAccount([
                        'school_name' => $validated['school_name'],
                        'contact_person' => $validated['contact_person'] ?: $validated['school_name'],
                        'email' => $emailLower,
                        'phone' => $phoneVal ?: ('0000' . random_int(100000, 999999)),
                        'address' => '',
                        'logo_path' => $validated['school_image'] ?? null,
                        'is_active' => true,
                    ]);
                    $validated['user_id'] = $created['user']->id;

                    return $created['user'];
                }
            }
        }

        return $existingJob?->user;
    }
}
