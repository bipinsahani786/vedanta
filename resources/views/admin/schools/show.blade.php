@extends('layouts.admin')

@section('title', 'School CRM: ' . ($profile?->school_name ?: $school->name))

@section('actions')
    <div class="flex flex-wrap items-center gap-2 sm:gap-3">
        <a href="{{ route('admin.schools.index') }}" class="text-sm text-gray-600 hover:underline">&larr; Back to Schools</a>

        <a href="{{ route('admin.schools.edit', $school->id) }}"
           class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl transition-colors flex items-center gap-1.5 shadow-sm">
            <i class="fas fa-edit"></i> Edit School Profile
        </a>
        <button type="button" onclick="openSendSchoolWhatsAppModal()"
                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl transition-colors flex items-center gap-1.5 shadow-sm cursor-pointer">
            <i class="fab fa-whatsapp"></i> Send WhatsApp (API)
        </button>

        @if($school->is_active)
            <a href="{{ route('admin.users.impersonate', $school->id) }}" target="_blank"
               class="px-4 py-2 bg-indigo-100 text-indigo-700 hover:bg-indigo-200 text-sm font-semibold rounded-xl transition-colors flex items-center gap-1.5 shadow-sm">
                <i class="fas fa-sign-in-alt"></i> Login as School
            </a>
        @endif

        <form action="{{ route('admin.schools.toggle-status', $school->id) }}" method="POST" class="inline">
            @csrf
            <button type="submit"
                    class="px-4 py-2 {{ $school->is_active ? 'bg-rose-100 text-rose-700 hover:bg-rose-200' : 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' }} text-sm font-semibold rounded-xl transition-colors flex items-center gap-1.5 shadow-sm cursor-pointer">
                <i class="fas {{ $school->is_active ? 'fa-ban' : 'fa-check-circle' }}"></i>
                <span>{{ $school->is_active ? 'Deactivate' : 'Activate' }}</span>
            </button>
        </form>
    </div>
@endsection

@section('content')
@php
    $schoolTitle = $profile?->school_name ?: $school->name;
    $logoUrl = ($profile && $profile->logo_path) ? Storage::url($profile->logo_path) : '';
    $photoUploadUrl = route('admin.schools.photo', $school->id);
@endphp

@if(session('school_temp_password'))
    <div class="mb-6 bg-amber-50 border border-amber-300 rounded-2xl p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div class="text-xs sm:text-sm text-amber-900">
            <p class="font-bold"><i class="fas fa-key mr-1.5 text-amber-600"></i> Auto-Generated Account Password (Shown Once Only)</p>
            <p class="mt-0.5 text-amber-800">
                Share this password securely with the school:
                <code class="font-mono font-extrabold bg-white px-2.5 py-0.5 rounded border border-amber-300 select-all ml-1">{{ session('school_temp_password') }}</code>
            </p>
        </div>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Left Column: Identity, Account & Checklist -->
    <div class="lg:col-span-1 space-y-6">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 bg-gradient-to-r from-blue-50/50 to-white flex items-center gap-4">
                <button type="button"
                        onclick='openAdminPhotoModal(@json($schoolTitle), @json("School #" . $school->id), @json($logoUrl), @json($photoUploadUrl), "School Logo / Photo")'
                        class="relative group shrink-0 rounded-2xl focus:outline-none cursor-pointer"
                        title="Click to enlarge or update school photo">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $schoolTitle }}" class="w-16 h-16 rounded-2xl object-cover border-2 border-white shadow group-hover:ring-4 group-hover:ring-blue-400/40 transition-all">
                    @else
                        <div class="w-16 h-16 rounded-2xl bg-blue-100 text-blue-700 flex items-center justify-center font-black text-2xl border-2 border-white shadow">
                            {{ strtoupper(substr($schoolTitle, 0, 1)) }}
                        </div>
                    @endif
                    <span class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-blue-600 text-white border-2 border-white flex items-center justify-center text-[10px] shadow">
                        <i class="fas {{ $logoUrl ? 'fa-search-plus' : 'fa-camera' }}"></i>
                    </span>
                </button>

                <div class="min-w-0">
                    <h2 class="text-lg font-extrabold text-gray-900 break-words">{{ $schoolTitle }}</h2>
                    <div class="mt-1 flex items-center gap-2 flex-wrap">
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $school->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                            {{ $school->is_active ? 'Active Account' : 'Inactive' }}
                        </span>
                        <span class="text-[11px] font-mono text-gray-500">#{{ $school->id }}</span>
                    </div>
                </div>
            </div>

            <div class="p-6 space-y-3 text-xs">
                <div class="flex justify-between gap-2 pb-2 border-b border-gray-100">
                    <span class="text-gray-400 font-bold uppercase">Account Name</span>
                    <span class="font-semibold text-gray-800 text-right">{{ $school->name }}</span>
                </div>
                <div class="flex justify-between gap-2 pb-2 border-b border-gray-100">
                    <span class="text-gray-400 font-bold uppercase">Contact Person</span>
                    <span class="font-semibold text-gray-800 text-right">{{ $profile?->contact_person ?: 'Not set' }}</span>
                </div>
                <div class="flex justify-between gap-2 pb-2 border-b border-gray-100">
                    <span class="text-gray-400 font-bold uppercase">Email</span>
                    <span class="font-semibold text-gray-800 text-right break-all">{{ $school->email }}</span>
                </div>
                <div class="flex justify-between gap-2 pb-2 border-b border-gray-100">
                    <span class="text-gray-400 font-bold uppercase">Phone</span>
                    <span class="font-semibold text-gray-800 text-right">{{ $school->phone ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-gray-400 font-bold uppercase">Joined</span>
                    <span class="font-semibold text-gray-800 text-right">{{ $school->created_at?->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</span>
                </div>

                <div class="pt-3">
                    <button type="button"
                            onclick='openAdminPhotoModal(@json($schoolTitle), @json("School #" . $school->id), @json($logoUrl), @json($photoUploadUrl), "School Logo / Photo")'
                            class="w-full py-2 px-3 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-bold transition-colors cursor-pointer">
                        <i class="fas fa-camera mr-1.5"></i> {{ $logoUrl ? 'View / Change School Photo' : 'Upload School Photo' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Saved Required Profile Checklist -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">Saved Profile Completeness</h3>
            <ul class="space-y-2 text-xs">
                @php
                    $checks = [
                        ['label' => 'School Name', 'ok' => !empty($profile?->school_name)],
                        ['label' => 'Contact Person', 'ok' => !empty($profile?->contact_person)],
                        ['label' => 'School Address', 'ok' => !empty($profile?->address)],
                        ['label' => 'School Photo / Logo', 'ok' => !empty($profile?->logo_path)],
                        ['label' => 'About / Description', 'ok' => !empty($profile?->about)],
                    ];
                @endphp
                @foreach($checks as $chk)
                    <li class="flex items-center justify-between py-1.5 border-b border-gray-50 last:border-0">
                        <span class="text-gray-700 font-medium">{{ $chk['label'] }}</span>
                        <span class="font-bold {{ $chk['ok'] ? 'text-emerald-600' : 'text-amber-600' }}">
                            <i class="fas {{ $chk['ok'] ? 'fa-check-circle' : 'fa-exclamation-circle' }} mr-1"></i>
                            {{ $chk['ok'] ? 'Saved' : 'Missing' }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <!-- Right Column: Institution Details, Job Stats & Job Posts -->
    <div class="lg:col-span-2 space-y-6">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm">
                <p class="text-[10px] font-bold uppercase text-gray-400">Total Jobs</p>
                <p class="text-2xl font-black text-gray-900 mt-0.5">{{ $jobSummary['total'] }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm">
                <p class="text-[10px] font-bold uppercase text-gray-400">Live Jobs</p>
                <p class="text-2xl font-black text-emerald-600 mt-0.5">{{ $jobSummary['live'] }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm">
                <p class="text-[10px] font-bold uppercase text-gray-400">Pending Review</p>
                <p class="text-2xl font-black text-amber-600 mt-0.5">{{ $jobSummary['pending'] }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm">
                <p class="text-[10px] font-bold uppercase text-gray-400">Rejected</p>
                <p class="text-2xl font-black text-rose-600 mt-0.5">{{ $jobSummary['rejected'] }}</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <h3 class="text-base font-bold text-gray-900"><i class="fas fa-university text-blue-600 mr-2"></i>Saved School Details</h3>
                <a href="{{ route('admin.schools.edit', $school->id) }}" class="text-xs font-bold text-blue-600 hover:underline">Edit Details</a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div class="bg-gray-50 p-3.5 rounded-xl border border-gray-100">
                    <span class="text-[10px] font-bold uppercase text-gray-400 block mb-1">Institution Name</span>
                    <span class="font-bold text-gray-900">{{ $profile?->school_name ?: 'Not provided yet' }}</span>
                </div>
                <div class="bg-gray-50 p-3.5 rounded-xl border border-gray-100">
                    <span class="text-[10px] font-bold uppercase text-gray-400 block mb-1">Contact Person</span>
                    <span class="font-bold text-gray-900">{{ $profile?->contact_person ?: 'Not provided yet' }}</span>
                </div>
                <div class="md:col-span-2 bg-gray-50 p-3.5 rounded-xl border border-gray-100">
                    <span class="text-[10px] font-bold uppercase text-gray-400 block mb-1">Address</span>
                    <span class="text-gray-800">{{ $profile?->address ?: 'No address saved yet.' }}</span>
                </div>
                <div class="md:col-span-2 bg-gray-50 p-3.5 rounded-xl border border-gray-100">
                    <span class="text-[10px] font-bold uppercase text-gray-400 block mb-1">About Institution</span>
                    <p class="text-gray-700 whitespace-pre-line leading-relaxed">{{ $profile?->about ?: 'No description saved yet.' }}</p>
                </div>
            </div>
        </div>

        <!-- Institution Agreement Review Section -->
        @php
            $hasAgreementFile = $profile && !empty($profile->agreement_path) && \Illuminate\Support\Facades\Storage::disk('public')->exists($profile->agreement_path);
            $agStatus = $profile?->agreement_status ?: ($hasAgreementFile ? 'pending' : 'not_uploaded');
            $agBadgeMap = [
                'approved' => ['label' => 'Approved', 'class' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
                'pending' => ['label' => 'Pending Approval', 'class' => 'bg-amber-100 text-amber-800 border-amber-200'],
                'rejected' => ['label' => 'Rejected', 'class' => 'bg-rose-100 text-rose-800 border-rose-200'],
                'not_uploaded' => ['label' => 'Not Uploaded', 'class' => 'bg-gray-100 text-gray-700 border-gray-200'],
            ];
            $agBadge = $agBadgeMap[$agStatus] ?? $agBadgeMap['not_uploaded'];
        @endphp
        <div id="agreement-section" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-3">
                <div class="flex items-center gap-2.5">
                    <h3 class="text-base font-bold text-gray-900">
                        <i class="fas fa-file-signature text-indigo-600 mr-2"></i>Institution Agreement
                    </h3>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $agBadge['class'] }}">
                        {{ $agBadge['label'] }}
                    </span>
                </div>

                <a href="{{ route('admin.schools.agreement.template', $school->id) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold transition-colors">
                    <i class="fas fa-file-pdf text-rose-600"></i> Download Blank PDF
                </a>
            </div>

            @if($hasAgreementFile)
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                    <div class="bg-gray-50 p-3 rounded-xl border border-gray-100">
                        <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">Uploaded On</span>
                        <span class="font-semibold text-gray-800">
                            {{ $profile->agreement_uploaded_at ? $profile->agreement_uploaded_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') . ' IST' : 'Recorded' }}
                        </span>
                    </div>
                    <div class="bg-gray-50 p-3 rounded-xl border border-gray-100">
                        <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">Last Reviewed</span>
                        <span class="font-semibold text-gray-800">
                            {{ $profile->agreement_reviewed_at ? $profile->agreement_reviewed_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') . ' IST' : 'Awaiting Review' }}
                        </span>
                    </div>
                    <div class="bg-gray-50 p-3 rounded-xl border border-gray-100">
                        <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">Reviewed By</span>
                        <span class="font-semibold text-gray-800">
                            {{ $profile->reviewer?->name ?? '—' }}
                        </span>
                    </div>
                </div>

                @if($agStatus === 'rejected' && !empty($profile->agreement_rejection_reason))
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800">
                        <p class="font-bold mb-0.5"><i class="fas fa-exclamation-circle mr-1"></i> Rejection Reason</p>
                        <p class="whitespace-pre-line">{{ $profile->agreement_rejection_reason }}</p>
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('admin.schools.agreement.file', $school->id) }}" target="_blank"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs transition-colors">
                        <i class="fas fa-eye"></i> View Uploaded Agreement
                    </a>
                    <a href="{{ route('admin.schools.agreement.file', ['id' => $school->id, 'download' => 1]) }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold border border-indigo-200 transition-colors">
                        <i class="fas fa-download"></i> Download Signed Copy
                    </a>
                </div>

                <div x-data="{ showRejectForm: {{ $errors->has('rejection_reason') ? 'true' : 'false' }} }" class="pt-3 border-t border-gray-100 space-y-3">
                    <div class="flex flex-wrap items-center gap-2.5">
                        @if($agStatus !== 'approved')
                            <form action="{{ route('admin.schools.agreement.approve', $school->id) }}" method="POST"
                                  onsubmit="return confirm('Approve this school\'s uploaded agreement?')">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs cursor-pointer transition-colors">
                                    <i class="fas fa-check-circle"></i> Approve Agreement
                                </button>
                            </form>
                        @endif

                        <button type="button" @click="showRejectForm = !showRejectForm"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold cursor-pointer transition-colors">
                            <i class="fas fa-times-circle"></i>
                            <span>{{ $agStatus === 'rejected' ? 'Update Rejection Reason' : 'Reject Agreement' }}</span>
                        </button>
                    </div>

                    <form x-show="showRejectForm" x-cloak action="{{ route('admin.schools.agreement.reject', $school->id) }}" method="POST"
                          class="bg-rose-50/70 border border-rose-200 rounded-xl p-4 space-y-3">
                        @csrf
                        <div>
                            <label for="rejection_reason" class="block text-xs font-bold text-rose-900 mb-1">
                                Rejection Reason <span class="text-rose-600">*</span>
                            </label>
                            <textarea id="rejection_reason" name="rejection_reason" rows="3" required maxlength="1000"
                                      placeholder="Explain why the uploaded agreement is rejected (e.g., missing signature/seal, unclear scan, wrong page)..."
                                      class="w-full rounded-xl border border-rose-200 bg-white px-3 py-2 text-xs text-gray-800 focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20 outline-none">{{ old('rejection_reason', $profile->agreement_rejection_reason) }}</textarea>
                            @error('rejection_reason')
                                <p class="text-xs text-rose-700 font-semibold mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex items-center justify-end gap-2">
                            <button type="button" @click="showRejectForm = false"
                                    class="px-3 py-1.5 rounded-lg bg-white border border-gray-200 text-gray-600 text-xs font-bold cursor-pointer">
                                Cancel
                            </button>
                            <button type="submit"
                                    class="px-4 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer shadow-xs">
                                Confirm Rejection
                            </button>
                        </div>
                    </form>
                </div>
            @else
                <div class="p-4 rounded-xl bg-gray-50 border border-dashed border-gray-200 text-xs text-gray-600 flex items-center gap-3">
                    <i class="fas fa-info-circle text-gray-400 text-base"></i>
                    <div>
                        <p class="font-bold text-gray-800">Signed agreement not uploaded yet</p>
                        <p class="text-gray-500 mt-0.5">The school can download the agreement PDF from their employer dashboard, sign &amp; stamp it, and upload it back here for your approval.</p>
                    </div>
                </div>
            @endif
        </div>

        <!-- Candidate Sharing Files for This School -->
        @if(isset($sharingFiles))
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-3">
                    <h3 class="text-base font-bold text-gray-900">
                        <i class="fas fa-folder-open text-blue-600 mr-2"></i>Candidate Sharing Files ({{ $sharingFiles->count() }})
                    </h3>
                    <a href="{{ route('admin.sharing-files.index', ['school_user_id' => $school->id]) }}"
                       class="px-3.5 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs">
                        <i class="fas fa-plus mr-1"></i> Create / Manage Sharing Files
                    </a>
                </div>
                @if($sharingFiles->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                        @foreach($sharingFiles as $sf)
                            <a href="{{ route('admin.sharing-files.show', $sf->id) }}"
                               class="p-3.5 rounded-xl border border-gray-200 hover:border-blue-400 bg-gray-50/70 flex items-center justify-between gap-2 transition-colors">
                                <div class="min-w-0">
                                    <div class="font-bold text-gray-900 truncate">{{ $sf->title }}</div>
                                    <div class="text-[11px] text-gray-500 mt-0.5">{{ $sf->categories_count }} categories · {{ $sf->entries_count }} candidates</div>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $sf->hasPassword() ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700' }}">
                                    {{ $sf->hasPassword() ? 'Locked' : 'Open' }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-gray-500">No sharing files created for this school yet.</p>
                @endif
            </div>
        @endif

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h3 class="text-base font-bold text-gray-900"><i class="fas fa-briefcase text-blue-600 mr-2"></i>Jobs Posted by This School</h3>
                <span class="text-xs font-bold text-gray-400">{{ $school->jobPosts->count() }} total</span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 text-xs">
                    <thead class="bg-gray-50 text-[10px] font-bold uppercase text-gray-500">
                        <tr>
                            <th class="px-5 py-3 text-left">Job Title</th>
                            <th class="px-5 py-3 text-left">Location</th>
                            <th class="px-5 py-3 text-left">Applicants</th>
                            <th class="px-5 py-3 text-left">Status</th>
                            <th class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($school->jobPosts as $job)
                            <tr class="hover:bg-gray-50/70">
                                <td class="px-5 py-3 font-bold text-gray-900">
                                    {{ $job->title }}
                                    <div class="text-[10px] text-gray-400 font-normal mt-0.5">{{ $job->category?->name ?? '' }} {{ $job->subject?->name ? '· ' . $job->subject->name : '' }}</div>
                                </td>
                                <td class="px-5 py-3 text-gray-600">{{ $job->city?->name ?? 'N/A' }}, {{ $job->state?->name ?? '' }}</td>
                                <td class="px-5 py-3 font-semibold text-gray-700">{{ $job->applications_count }}</td>
                                <td class="px-5 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $job->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($job->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                                        {{ ucfirst($job->status) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('admin.jobs.show', $job->id) }}" class="text-blue-600 font-bold hover:underline">View Job</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-gray-400 italic">No job posts created by this school yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@include('admin.crm.partials.photo-modal')

<!-- Send School WhatsApp Modal -->
<div id="sendSchoolWhatsAppModal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl relative">
        <div class="flex justify-between items-center pb-3 mb-4 border-b border-gray-100">
            <div>
                <h3 class="font-bold text-lg text-gray-900 flex items-center gap-2">
                    <i class="fab fa-whatsapp text-emerald-600"></i> Send WhatsApp to School
                </h3>
                <p class="text-xs text-gray-500 mt-0.5">To: <strong>{{ $schoolTitle }}</strong> ({{ $school->phone ?: 'No phone' }})</p>
            </div>
            <button type="button" onclick="closeSendSchoolWhatsAppModal()" class="text-gray-400 hover:text-gray-600 text-lg cursor-pointer">&times;</button>
        </div>

        <form action="{{ route('admin.schools.send-whatsapp', $school->id) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Mode</label>
                <select name="send_mode" onchange="toggleSingleSchoolWaFields(this.value)" class="w-full rounded-xl border-gray-300 text-sm py-2 px-3">
                    <option value="template">Approved Template</option>
                    <option value="session">24h Session Text</option>
                </select>
            </div>
            <div id="singleSchoolWaTemplateWrap" class="space-y-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Template</label>
                    <select name="template_name" class="w-full rounded-xl border-gray-300 text-sm py-2 px-3">
                        @foreach(($whatsappTemplates ?? []) as $tmpl)
                            <option value="{{ $tmpl['display_name'] }}" {{ $tmpl['display_name'] === 'vpa_school_profiles_followup' ? 'selected' : '' }}>
                                {{ $tmpl['display_name'] }} ({{ $tmpl['param_count'] }}p)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Variable 1</label>
                    <input type="text" name="params[]" value="{first_name}" class="w-full rounded-xl border-gray-300 text-sm py-2 px-3">
                </div>
            </div>
            <div id="singleSchoolWaSessionWrap" class="hidden">
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Session Message</label>
                <textarea name="session_message" rows="3" placeholder="Hi {first_name}, ..." class="w-full rounded-xl border-gray-300 text-sm py-2 px-3"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                <button type="button" onclick="closeSendSchoolWhatsAppModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-xl text-xs font-bold cursor-pointer">Cancel</button>
                <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold cursor-pointer">
                    <i class="fab fa-whatsapp mr-1"></i> Send WhatsApp
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openSendSchoolWhatsAppModal() {
        document.getElementById('sendSchoolWhatsAppModal').classList.remove('hidden');
    }
    function closeSendSchoolWhatsAppModal() {
        document.getElementById('sendSchoolWhatsAppModal').classList.add('hidden');
    }
    function toggleSingleSchoolWaFields(mode) {
        document.getElementById('singleSchoolWaTemplateWrap').classList.toggle('hidden', mode !== 'template');
        document.getElementById('singleSchoolWaSessionWrap').classList.toggle('hidden', mode !== 'session');
    }
</script>
@endpush
@endsection
