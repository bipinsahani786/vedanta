<?php

namespace App\Http\Controllers;

use App\Models\JobPost;
use App\Models\Category;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\ClientLogo;
use App\Models\Subject;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $recentJobs = JobPost::with(['category', 'subject', 'state', 'city', 'qualification'])
            ->where('status', 'approved')
            ->latest()
            ->take(6)
            ->get();
            
        $categories = Category::where('is_active', true)->withCount(['jobs' => function ($query) {
            $query->acceptingApplications();
        }])->get();

        $services = Service::where('is_active', true)->get();
        $testimonials = Testimonial::where('is_active', true)->latest()->get();
        $clients = ClientLogo::where('is_active', true)->latest()->get();

        $totalJobs = JobPost::acceptingApplications()->count();
        $totalApplications = \App\Models\JobApplication::count();
        $totalEmployers = \App\Models\User::where('role', 'employer')->count();
        $totalCandidates = \App\Models\User::where('role', 'candidate')->count();

        $featuredSchools = collect();
        if ($totalJobs > 0 && $clients->isNotEmpty()) {
            $activeJobsForMatching = JobPost::where('status', 'approved')
                ->select(['id', 'school_name', 'title', 'description'])
                ->get();

            $featuredSchools = $clients
                ->filter(fn ($client) => ! empty(trim((string) $client->name)) && ! empty($client->logo_path))
                ->map(function ($client) use ($activeJobsForMatching) {
                    $schoolName = trim((string) $client->name);
                    $matchedCount = $activeJobsForMatching->filter(function ($job) use ($schoolName) {
                        $jobSchool = trim((string) ($job->school_name ?? ''));
                        $isPublicSchoolName = $jobSchool !== '' && ! in_array(strtolower($jobSchool), [
                            'trusted education partner',
                            'reputed school',
                            'school name confidential',
                        ], true);

                        if ($isPublicSchoolName && stripos($jobSchool, $schoolName) !== false) {
                            return true;
                        }

                        return stripos((string) ($job->title ?? ''), $schoolName) !== false
                            || stripos(strip_tags((string) ($job->description ?? '')), $schoolName) !== false;
                    })->count();

                    return (object) [
                        'name' => $schoolName,
                        'logo_path' => $client->logo_path,
                        'matched_jobs_count' => $matchedCount,
                        'jobs_url' => $matchedCount > 0 ? route('jobs', ['q' => $schoolName]) : route('jobs'),
                    ];
                })
                ->sortByDesc('matched_jobs_count')
                ->values();
        }

        return view('welcome', compact('recentJobs', 'categories', 'services', 'testimonials', 'clients', 'featuredSchools', 'totalJobs', 'totalApplications', 'totalEmployers', 'totalCandidates'));
    }
    public function categoryJobs($id)
    {
        $category = Category::findOrFail($id);
        $jobs = JobPost::with([
                'category',
                'subject',
                'state',
                'city',
                'qualification'
            ])
            ->where('category_id', $id)
            ->where('status', 'approved')
            ->latest()
            ->get();
            
        $activeSubjectIds = $jobs->pluck('subject_id')->filter()->unique()->toArray();
        $subjects = Subject::whereIn('id', $activeSubjectIds)->where('is_active', true)->get();
        return view('category-jobs', compact('category', 'subjects', 'jobs'));
    }

    public function serviceDetails($slug)
    {
        $service = Service::where('slug', $slug)->firstOrFail();
        return view('service-details', compact('service'));
    }


    public function jobs(\Illuminate\Http\Request $request)
    {
        $query = JobPost::with(['category', 'subject', 'state', 'city', 'qualification'])
            ->where('status', 'approved');

        if ($request->filled('q') || $request->filled('search')) {
            $searchTerm = trim($request->input('q') ?? $request->input('search'));
            $isAdminSearch = auth()->check() && auth()->user()->isAdmin();
            $query->where(function($q) use ($searchTerm, $isAdminSearch) {
                $q->where('title', 'like', "%{$searchTerm}%")
                  ->orWhere('description', 'like', "%{$searchTerm}%")
                  ->when($isAdminSearch, fn($sq) => $sq->orWhere('school_name', 'like', "%{$searchTerm}%"))
                  ->orWhereHas('subject', function($sq) use ($searchTerm) {
                      $sq->where('name', 'like', "%{$searchTerm}%");
                  })
                  ->orWhereHas('category', function($cq) use ($searchTerm) {
                      $cq->where('name', 'like', "%{$searchTerm}%");
                  })
                  ->when($isAdminSearch, fn($cq) => $cq->orWhereHas('city', function($cty) use ($searchTerm) {
                      $cty->where('name', 'like', "%{$searchTerm}%");
                  }))
                  ->orWhereHas('state', function($st) use ($searchTerm) {
                      $st->where('name', 'like', "%{$searchTerm}%");
                  })
                  ->orWhereHas('qualification', function($qq) use ($searchTerm) {
                      $qq->where('name', 'like', "%{$searchTerm}%");
                  });

                if (preg_match('/\d+/', $searchTerm, $numMatches)) {
                    $idNum = (int)$numMatches[0];
                    $q->orWhere('id', $idNum);
                    if ($idNum > 1000) {
                        $q->orWhere('id', $idNum - 1000);
                    }
                }
            });
        }

        if ($request->filled('state')) {
            $query->where('state_id', $request->state);
        }

        if ($request->filled('subject')) {
            $query->where('subject_id', $request->subject);
        }

        if ($request->filled('class')) {
            $query->where('category_id', $request->class);
        }

        if ($request->filled('categories') && is_array($request->categories)) {
            $query->whereIn('category_id', $request->categories);
        }

        if ($request->filled('job_type')) {
            $query->where('job_type', $request->job_type);
        }

        $vacancyStatus = $request->input('vacancy_status');
        if ($vacancyStatus && array_key_exists($vacancyStatus, JobPost::vacancyStatusCatalog())) {
            if ($vacancyStatus === JobPost::VACANCY_STATUS_LIVE) {
                $query->where(function ($q) {
                    $q->where('vacancy_status', JobPost::VACANCY_STATUS_LIVE)->orWhereNull('vacancy_status');
                });
            } else {
                $query->where('vacancy_status', $vacancyStatus);
            }
        }

        $sort = $request->get('sort', 'latest');
        switch ($sort) {
            case 'oldest':
                $query->orderBy('created_at', 'asc');
                break;
            case 'salary_high':
                $query->orderByRaw('COALESCE(salary_max, salary_min, 0) DESC');
                break;
            case 'salary_low':
                $query->orderByRaw('COALESCE(salary_min, salary_max, 0) ASC');
                break;
            case 'latest':
            default:
                $query->orderBy('created_at', 'desc');
                break;
        }

        $jobs = $query->paginate(12)->withQueryString();

        $states = \App\Models\State::where('is_active', true)->orderBy('name')->get();
        $subjects = \App\Models\Subject::where('is_active', true)->orderBy('name')->get();
        $categories = \App\Models\Category::where('is_active', true)->orderBy('name')->get();
            
        return view('jobs', compact('jobs', 'states', 'subjects', 'categories'));
    }

    public function jobSuggestions(\Illuminate\Http\Request $request)
    {
        $q = trim($request->get('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['jobs' => []]);
        }

        $isAdminSearch = auth()->check() && auth()->user()->isAdmin();
        $jobs = JobPost::where('status', 'approved')
            ->where(function($query) use ($q, $isAdminSearch) {
                $query->where('title', 'like', "%{$q}%")
                      ->orWhere('description', 'like', "%{$q}%")
                      ->when($isAdminSearch, fn($sq) => $sq->orWhere('school_name', 'like', "%{$q}%"))
                      ->orWhereHas('subject', fn($sq) => $sq->where('name', 'like', "%{$q}%"))
                      ->orWhereHas('category', fn($cq) => $cq->where('name', 'like', "%{$q}%"))
                      ->when($isAdminSearch, fn($cq) => $cq->orWhereHas('city', fn($cty) => $cty->where('name', 'like', "%{$q}%")))
                      ->orWhereHas('state', fn($st) => $st->where('name', 'like', "%{$q}%"));

                if (preg_match('/\d+/', $q, $numMatches)) {
                    $idNum = (int)$numMatches[0];
                    $query->orWhere('id', $idNum);
                    if ($idNum > 1000) {
                        $query->orWhere('id', $idNum - 1000);
                    }
                }
            })
            ->with(['city', 'state', 'subject'])
            ->latest()
            ->take(6)
            ->get()
            ->map(function($job) {
                return [
                    'id' => $job->id,
                    'title' => $job->title ?? 'Teaching Opportunity',
                    'subject' => $job->subject?->name,
                    'city' => $job->getMaskedLocation(),
                    'url' => route('jobs.show', $job->id)
                ];
            });

        return response()->json(['jobs' => $jobs]);
    }

    public function storeContact(\Illuminate\Http\Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'required|string|max:20',
            'message' => 'required|string'
        ]);

        $contactLead = \App\Models\ContactLead::create($request->only(['name', 'email', 'phone', 'message']));

        try {
            app(\App\Services\KrayaService::class)->syncContactLead($contactLead);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Kraya sync failed on contact form: ' . $e->getMessage());
        }

        try {
            app(\App\Services\KrayaWhatsAppService::class)->sendEventTemplate(
                'website_lead_welcome',
                $contactLead->phone,
                $contactLead->name,
                [app(\App\Services\KrayaWhatsAppService::class)->firstName($contactLead->name, 'there')]
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Kraya WhatsApp welcome skipped on contact form: ' . $e->getMessage());
        }

        // Notify Admin of new lead
        $adminUser = \App\Models\User::where('role', 'admin')->first();
        if ($adminUser) {
            \Illuminate\Support\Facades\DB::table('notifications')->insert([
                'id' => \Illuminate\Support\Str::uuid(),
                'type' => 'App\Notifications\NewContactLead',
                'notifiable_type' => 'App\Models\User',
                'notifiable_id' => $adminUser->id,
                'data' => json_encode([
                    'title' => 'New Contact Query',
                    'message' => $request->name . ' has submitted a new contact query.',
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true, 
                'message' => 'Thank you for your message. We will get back to you shortly.'
            ]);
        }

        return back()->with('success', 'Thank you for your message. We will get back to you shortly.');
    }

    public function storeWhatsAppLead(\Illuminate\Http\Request $request, \App\Services\KrayaService $kraya)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'inquiry_type' => 'nullable|string|max:100',
            'message' => 'nullable|string|max:1000',
        ]);

        $cleanName = trim((string) $validated['name']);
        $cleanPhone = trim((string) $validated['phone']);
        $formattedPhone = $kraya->formatPhone($cleanPhone);

        if ($formattedPhone === null) {
            $errorMsg = 'Please enter a valid 10-digit WhatsApp mobile number.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg,
                    'errors' => ['phone' => [$errorMsg]],
                ], 422);
            }

            return back()->withErrors(['phone' => $errorMsg])->withInput();
        }

        $inquiryType = trim((string) ($validated['inquiry_type'] ?? 'General Enquiry')) ?: 'General Enquiry';
        $cleanEmail = !empty($validated['email']) ? strtolower(trim((string) $validated['email'])) : null;
        $cleanMessage = trim((string) ($validated['message'] ?? ''));

        $storedMessage = '[WhatsApp Chat - ' . $inquiryType . '] '
            . ($cleanMessage !== '' ? $cleanMessage : 'Visitor requested WhatsApp chat from website.');

        $contactLead = \App\Models\ContactLead::create([
            'name' => $cleanName,
            'email' => $cleanEmail,
            'phone' => $formattedPhone,
            'message' => $storedMessage,
        ]);

        $krayaSynced = false;
        try {
            $krayaSynced = $kraya->upsertLead(
                $cleanName,
                $formattedPhone,
                $cleanEmail,
                $storedMessage,
                [
                    'source' => 'Website WhatsApp Chat',
                    'inquiry_type' => $inquiryType,
                    'contact_lead_id' => $contactLead->id,
                    'stage' => 'New Lead',
                ]
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Kraya sync failed on WhatsApp lead modal: ' . $e->getMessage());
        }

        try {
            app(\App\Services\KrayaWhatsAppService::class)->sendEventTemplate(
                'website_lead_welcome',
                $formattedPhone,
                $cleanName,
                [app(\App\Services\KrayaWhatsAppService::class)->firstName($cleanName, 'there')]
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Kraya WhatsApp welcome skipped on WhatsApp modal: ' . $e->getMessage());
        }

        try {
            $adminUser = \App\Models\User::where('role', 'admin')->first();
            if ($adminUser) {
                \Illuminate\Support\Facades\DB::table('notifications')->insert([
                    'id' => \Illuminate\Support\Str::uuid(),
                    'type' => 'App\Notifications\NewContactLead',
                    'notifiable_type' => 'App\Models\User',
                    'notifiable_id' => $adminUser->id,
                    'data' => json_encode([
                        'title' => 'New WhatsApp Chat Lead',
                        'message' => $cleanName . ' (' . $inquiryType . ') initiated a WhatsApp enquiry.',
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Admin notification failed for WhatsApp lead: ' . $e->getMessage());
        }

        $waText = "Hello Vedanta Placement Agency, I am {$cleanName} ({$inquiryType}).";
        if ($cleanMessage !== '') {
            $waText .= ' ' . $cleanMessage;
        }
        $whatsappUrl = 'https://wa.me/917070938975?text=' . rawurlencode($waText);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'kraya_synced' => $krayaSynced,
                'whatsapp_url' => $whatsappUrl,
                'message' => 'Details saved! Opening WhatsApp...',
            ]);
        }

        return redirect()->away($whatsappUrl);
    }
   

        public function services()
        {
            $services = Service::where('is_active', true)->latest()->get();
            return view('services', compact('services'));
        }

        public function getSubjects($categoryId)
    {
        $category = \App\Models\Category::findOrFail($categoryId);
        return response()->json($category->subjects()->where('is_active', true)->orderBy('name')->get());
    }

    public function getSpecializations($subjectId)
    {
        $subject = \App\Models\Subject::findOrFail($subjectId);
        return response()->json($subject->specializations()->where('is_active', true)->orderBy('name')->get());
    }
}
