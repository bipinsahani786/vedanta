<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\JobPost;
use App\Models\Category;
use App\Models\Subject;
use App\Models\Qualification;
use App\Models\State;
use App\Models\City;

class JobController extends Controller
{
    public function index(Request $request)
    {
        $userId = auth()->id();
        $stats = JobPost::statusSummary($userId);
        $query = JobPost::where('user_id', $userId);

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $jobs = $query->latest()->paginate(10)->withQueryString();
        return view('employer.jobs.index', compact('jobs', 'stats'));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)->get();
        $subjects = Subject::where('is_active', true)->get();
        $qualifications = Qualification::where('is_active', true)->get();
        $states = State::where('is_active', true)->get();
        
        $profile = auth()->user()->employerProfile;

        return view('employer.jobs.create', compact('categories', 'subjects', 'qualifications', 'states', 'profile'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'school_name' => 'nullable|string|max:255',
            'school_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'contact_person' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'jobs' => 'required|array|min:1',
            'jobs.*.title' => 'required|string|max:255',
            'jobs.*.description' => 'required|string',
            'jobs.*.category_id' => 'required|exists:categories,id',
            'jobs.*.subject_id' => 'required|exists:subjects,id',
            'jobs.*.qualification_id' => 'required|exists:qualifications,id',
            'jobs.*.state_id' => 'required|exists:states,id',
            'jobs.*.city_id' => 'required|exists:cities,id',
            'jobs.*.salary_mode' => 'nullable|string|in:range,starting_amount,maximum_amount,exact_amount',
            'jobs.*.salary_min' => 'nullable|numeric|min:0',
            'jobs.*.salary_max' => 'nullable|numeric|min:0',
            'jobs.*.salary_rate' => 'nullable|string|max:50',
            'jobs.*.salary_range' => 'nullable|string|max:255',
        ]);

        $schoolImagePath = null;
        if ($request->hasFile('school_image')) {
            $schoolImagePath = $request->file('school_image')->store('schools', 'public');
        }

        foreach ($request->jobs as $jobData) {
            $mode = $jobData['salary_mode'] ?? 'range';
            $min = isset($jobData['salary_min']) && $jobData['salary_min'] !== '' ? (float) $jobData['salary_min'] : null;
            $max = isset($jobData['salary_max']) && $jobData['salary_max'] !== '' ? (float) $jobData['salary_max'] : null;
            $rate = $jobData['salary_rate'] ?? 'per month';

            // Auto-generate formatted salary_range for backwards-compatibility
            $salaryRange = $jobData['salary_range'] ?? null;
            if ($mode === 'range' && $min > 0 && $max > 0) {
                $salaryRange = '₹' . number_format($min) . ' – ₹' . number_format($max) . ' ' . $rate;
            } elseif ($mode === 'starting_amount' && $min > 0) {
                $salaryRange = 'From ₹' . number_format($min) . ' ' . $rate;
            } elseif ($mode === 'maximum_amount' && $max > 0) {
                $salaryRange = 'Up to ₹' . number_format($max) . ' ' . $rate;
            } elseif ($mode === 'exact_amount' && $min > 0) {
                $salaryRange = '₹' . number_format($min) . ' ' . $rate;
            }

            $job = JobPost::create([
                'user_id' => auth()->id(),
                'school_name' => $request->school_name,
                'school_image' => $schoolImagePath,
                'contact_person' => $request->contact_person,
                'email' => $request->email,
                'phone' => $request->phone,
                'title' => $jobData['title'],
                'description' => $jobData['description'],
                'category_id' => $jobData['category_id'],
                'subject_id' => $jobData['subject_id'],
                'qualification_id' => $jobData['qualification_id'],
                'state_id' => $jobData['state_id'],
                'city_id' => $jobData['city_id'],
                'salary_mode' => $mode,
                'salary_min' => $min,
                'salary_max' => $max,
                'salary_rate' => $rate,
                'salary_range' => $salaryRange,
                'status' => 'pending',
            ]);

            if (auth()->check()) {
                app(\App\Services\KrayaService::class)->syncStage(auth()->user(), 'School Requirement Received', 'Employer Job Posted');
            }

            // Send Email to Employer
            if ($job->email) {
                try {
                    \Illuminate\Support\Facades\Mail::to($job->email)->send(new \App\Mail\JobSubmittedForApprovalMail($job));
                } catch (\Exception $e) {
                    \Log::error('Failed to send job submitted email to employer: ' . $e->getMessage());
                }
            } elseif (auth()->user()->email) {
                try {
                    \Illuminate\Support\Facades\Mail::to(auth()->user()->email)->send(new \App\Mail\JobSubmittedForApprovalMail($job));
                } catch (\Exception $e) {
                    \Log::error('Failed to send job submitted email to employer: ' . $e->getMessage());
                }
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
                    'message' => auth()->user()->name . ' has posted a new job vacancy.',
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()->route('employer.jobs.index')->with('success', 'Job posted successfully. It will be live once approved by admin.');
    }

    public function show($id)
    {
        $job = JobPost::where('user_id', auth()->id())->findOrFail($id);
        return view('employer.jobs.show', compact('job'));
    }

    public function edit($id)
    {
        $job = JobPost::where('user_id', auth()->id())->findOrFail($id);
        
        if ($job->status !== 'pending') {
            return redirect()->route('employer.jobs.index')->with('error', 'Only pending jobs can be edited.');
        }

        $categories = Category::where('is_active', true)->get();
        $subjects = Subject::where('is_active', true)->get();
        $qualifications = Qualification::where('is_active', true)->get();
        $states = State::where('is_active', true)->get();
        $cities = City::where('state_id', $job->state_id)->where('is_active', true)->get();

        return view('employer.jobs.edit', compact('job', 'categories', 'subjects', 'qualifications', 'states', 'cities'));
    }

    public function update(Request $request, $id)
    {
        $job = JobPost::where('user_id', auth()->id())->findOrFail($id);
        
        if ($job->status !== 'pending') {
            return redirect()->route('employer.jobs.index')->with('error', 'Only pending jobs can be edited.');
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'school_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'description' => 'required|string',
            'category_id' => 'required|exists:categories,id',
            'subject_id' => 'required|exists:subjects,id',
            'qualification_id' => 'required|exists:qualifications,id',
            'state_id' => 'required|exists:states,id',
            'city_id' => 'required|exists:cities,id',
            'salary_mode' => 'nullable|string|in:range,starting_amount,maximum_amount,exact_amount',
            'salary_min' => 'nullable|numeric|min:0',
            'salary_max' => 'nullable|numeric|min:0',
            'salary_rate' => 'nullable|string|max:50',
            'salary_range' => 'nullable|string|max:255',
        ]);

        $mode = $request->input('salary_mode', 'range');
        $min = $request->filled('salary_min') ? (float) $request->input('salary_min') : null;
        $max = $request->filled('salary_max') ? (float) $request->input('salary_max') : null;
        $rate = $request->input('salary_rate', 'per month');

        $salaryRange = $request->input('salary_range');
        if ($mode === 'range' && $min > 0 && $max > 0) {
            $salaryRange = '₹' . number_format($min) . ' – ₹' . number_format($max) . ' ' . $rate;
        } elseif ($mode === 'starting_amount' && $min > 0) {
            $salaryRange = 'From ₹' . number_format($min) . ' ' . $rate;
        } elseif ($mode === 'maximum_amount' && $max > 0) {
            $salaryRange = 'Up to ₹' . number_format($max) . ' ' . $rate;
        } elseif ($mode === 'exact_amount' && $min > 0) {
            $salaryRange = '₹' . number_format($min) . ' ' . $rate;
        }

        $updateData = $request->only([
            'title', 'description', 'category_id', 'subject_id', 'qualification_id', 'state_id', 'city_id'
        ]);
        $updateData['salary_mode'] = $mode;
        $updateData['salary_min'] = $min;
        $updateData['salary_max'] = $max;
        $updateData['salary_rate'] = $rate;
        $updateData['salary_range'] = $salaryRange;

        if ($request->hasFile('school_image')) {
            $updateData['school_image'] = $request->file('school_image')->store('schools', 'public');
        } elseif ($request->input('remove_school_image') === '1') {
            $updateData['school_image'] = null;
        }

        $job->update($updateData);

        return redirect()->route('employer.jobs.index')->with('success', 'Job updated successfully.');
    }

    public function destroy($id)
    {
        $job = JobPost::where('user_id', auth()->id())->findOrFail($id);
        $job->delete();
        return redirect()->route('employer.jobs.index')->with('success', 'Job deleted successfully.');
    }
}
