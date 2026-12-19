@extends('layouts.admin')

@section('title', 'Access Requests')
@section('subtitle', 'Review School requests for candidate profiles and Candidate requests to unlock job school details.')

@section('content')
@if(session('success'))
    <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-medium">
        {{ session('success') }}
    </div>
@endif
@if(session('warning'))
    <div class="mb-4 bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-xl text-sm font-medium">
        {{ session('warning') }}
    </div>
@endif

{{-- Sub-section Tabs: School -> Candidate Profile vs Candidate -> Job School Details --}}
<div class="mb-6 flex flex-wrap items-center gap-2 bg-white p-1.5 rounded-2xl border border-gray-200 shadow-xs w-fit">
    <a href="{{ route('admin.access-requests.index', ['tab' => 'school']) }}"
       class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all {{ ($activeTab ?? 'school') === 'school' ? 'bg-blue-600 text-white shadow-xs' : 'text-gray-600 hover:bg-gray-100' }}">
        <i class="fas fa-school"></i>
        <span>School → Candidate Profiles</span>
        @if(($stats['pending'] ?? 0) > 0)
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold {{ ($activeTab ?? 'school') === 'school' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800' }}">{{ $stats['pending'] }}</span>
        @endif
    </a>
    <a href="{{ route('admin.access-requests.index', ['tab' => 'candidate']) }}"
       class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all {{ ($activeTab ?? 'school') === 'candidate' ? 'bg-blue-600 text-white shadow-xs' : 'text-gray-600 hover:bg-gray-100' }}">
        <i class="fas fa-user-lock"></i>
        <span>Candidate → Job School Details</span>
        @if(($jobAccessStats['pending'] ?? 0) > 0)
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold {{ ($activeTab ?? 'school') === 'candidate' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800' }}">{{ $jobAccessStats['pending'] }}</span>
        @endif
    </a>
</div>

@if(($activeTab ?? 'school') === 'candidate')
    @if(!($jobAccessReady ?? false))
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-6 text-sm text-amber-800">
            Candidate job access request table is not migrated yet. Please run <code class="font-mono font-bold">php artisan migrate --force</code>.
        </div>
    @else
        <div class="space-y-6">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                @php
                    $jobKpis = [
                        ['key' => null, 'label' => 'All Requests', 'count' => $jobAccessStats['total'] ?? 0, 'color' => 'text-blue-600'],
                        ['key' => 'pending', 'label' => 'Pending Review', 'count' => $jobAccessStats['pending'] ?? 0, 'color' => 'text-amber-600'],
                        ['key' => 'approved', 'label' => 'Approved', 'count' => $jobAccessStats['approved'] ?? 0, 'color' => 'text-emerald-600'],
                        ['key' => 'declined', 'label' => 'Declined', 'count' => $jobAccessStats['declined'] ?? 0, 'color' => 'text-rose-600'],
                    ];
                @endphp
                @foreach($jobKpis as $jk)
                    @php $isAct = $jk['key'] === null ? !request('job_status') : request('job_status') === $jk['key']; @endphp
                    <a href="{{ request()->fullUrlWithQuery(['tab' => 'candidate', 'job_status' => $jk['key'], 'job_page' => null]) }}"
                       class="bg-white rounded-2xl border p-4 shadow-xs transition-all {{ $isAct ? 'border-blue-600 ring-2 ring-blue-500/20' : 'border-gray-100 hover:border-gray-300' }}">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-500">{{ $jk['label'] }}</p>
                        <p class="text-2xl font-black mt-1 {{ $jk['color'] }}">{{ $jk['count'] }}</p>
                    </a>
                @endforeach
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                    <form action="{{ route('admin.access-requests.index') }}" method="GET" class="flex flex-wrap items-center gap-2 flex-1 min-w-[260px]">
                        <input type="hidden" name="tab" value="candidate">
                        <div class="relative flex-1 min-w-[220px] max-w-md">
                            <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                            <input type="text" name="job_search" value="{{ request('job_search') }}"
                                   placeholder="Search candidate name/VPA ID or job/school..."
                                   class="w-full pl-9 pr-4 py-2 rounded-xl border border-gray-200 text-sm focus:border-blue-600 outline-none">
                        </div>
                        <select name="job_status" onchange="this.form.submit()" class="rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-700 bg-white outline-none">
                            <option value="">All Statuses</option>
                            <option value="pending" {{ request('job_status') === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="approved" {{ request('job_status') === 'approved' ? 'selected' : '' }}>Approved</option>
                            <option value="declined" {{ request('job_status') === 'declined' ? 'selected' : '' }}>Declined</option>
                        </select>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer">Filter</button>
                        @if(request()->anyFilled(['job_search', 'job_status']))
                            <a href="{{ route('admin.access-requests.index', ['tab' => 'candidate']) }}" class="px-3 py-2 rounded-xl text-xs font-semibold text-gray-500 hover:bg-gray-100">Reset</a>
                        @endif
                    </form>
                    <span class="text-xs text-gray-400 font-medium">
                        Showing {{ $jobAccessRequests->firstItem() ?? 0 }} to {{ $jobAccessRequests->lastItem() ?? 0 }} of {{ $jobAccessRequests->total() }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-sm">
                        <thead class="bg-gray-50 text-[11px] font-bold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3 w-10 text-center">
                                    <input type="checkbox" data-bulk-master="job-access-requests" onchange="AdminBulk.toggleAll('job-access-requests', this)"
                                           class="w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 cursor-pointer" title="Select All">
                                </th>
                                <th class="px-6 py-3 text-left">Candidate &amp; Plan</th>
                                <th class="px-6 py-3 text-left">Requested Job &amp; Hidden School</th>
                                <th class="px-6 py-3 text-left">Status &amp; Note</th>
                                <th class="px-6 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse($jobAccessRequests as $jr)
                                @php
                                    $cand = $jr->candidate;
                                    $cp = $cand?->profile;
                                    $jp = $jr->jobPost;
                                    $jrBadge = match ($jr->status) {
                                        'approved' => 'bg-emerald-100 text-emerald-800',
                                        'declined' => 'bg-rose-100 text-rose-800',
                                        default => 'bg-amber-100 text-amber-800',
                                    };
                                @endphp
                                <tr class="hover:bg-gray-50/70 transition-colors">
                                    <td class="px-4 py-4 align-top w-10 text-center">
                                        <input type="checkbox" value="{{ $jr->id }}" data-bulk-cb="job-access-requests" onchange="AdminBulk.sync('job-access-requests', this)"
                                               class="w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 cursor-pointer">
                                    </td>
                                    <td class="px-6 py-4 align-top">
                                        <a href="{{ $cand ? route('admin.crm.show', $cand->id) : '#' }}" class="font-bold text-gray-900 hover:text-blue-600 block">
                                            {{ $cand?->name ?? 'Unknown Candidate' }}
                                        </a>
                                        <div class="text-xs font-mono text-gray-500 mt-0.5">{{ $cp?->vpa_id ?? ('#' . $jr->candidate_user_id) }} · {{ $cand?->phone }}</div>
                                        <div class="text-[11px] text-gray-600 mt-1 flex items-center gap-1.5 flex-wrap">
                                            <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 font-bold uppercase text-[10px]">{{ $cp?->plan_type ? ucfirst($cp->plan_type) : 'Standard' }}</span>
                                            <span>Quota: {{ $cp?->used_applications ?? 0 }}/{{ $cp?->total_allowed_applications ?? 0 }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 align-top">
                                        <a href="{{ $jp ? route('admin.jobs.show', $jp->id) : '#' }}" class="font-bold text-gray-900 hover:text-blue-600 block">
                                            {{ $jp?->title ?? 'Job Post' }} <span class="text-xs font-mono text-blue-600">({{ $jp?->job_code }})</span>
                                        </a>
                                        <div class="text-xs font-semibold text-gray-700 mt-0.5">{{ $jp?->school_name ?? 'N/A' }}</div>
                                        <div class="text-[11px] text-gray-500 mt-0.5">{{ $jp?->city?->name }}, {{ $jp?->state?->name }}</div>
                                        <div class="text-[11px] text-gray-400 mt-0.5">Requested {{ $jr->created_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</div>
                                    </td>
                                    <td class="px-6 py-4 align-top text-xs space-y-1">
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $jrBadge }}">
                                            {{ $jr->statusLabel() }}
                                        </span>
                                        @if(!empty($jr->candidate_note))
                                            <div class="text-[11px] text-gray-600 italic max-w-xs">"{{ $jr->candidate_note }}"</div>
                                        @endif
                                        @if($jr->reviewed_at)
                                            <div class="text-[10px] text-gray-400">Reviewed {{ $jr->reviewed_at->timezone('Asia/Kolkata')->format('d M, h:i A') }} IST</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 align-top text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            @if($jr->status !== 'approved')
                                                <form action="{{ route('admin.access-requests.job-access.review', $jr->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="decision" value="approve">
                                                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                                                        <i class="fas fa-check mr-1"></i> Approve Access
                                                    </button>
                                                </form>
                                            @endif
                                            @if($jr->status !== 'declined')
                                                <form action="{{ route('admin.access-requests.job-access.review', $jr->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="decision" value="decline">
                                                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold cursor-pointer">
                                                        <i class="fas fa-times mr-1"></i> {{ $jr->status === 'approved' ? 'Revoke' : 'Decline' }}
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-gray-400">
                                        No candidate job school access requests found yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($jobAccessRequests->hasPages())
                    <div class="p-4 border-t border-gray-100">{{ $jobAccessRequests->links() }}</div>
                @endif
            </div>

            @include('admin.partials.bulk-select', [
                'scope' => 'job-access-requests',
                'actionUrl' => route('admin.access-requests.job-access.bulk-action'),
                'itemLabel' => 'Job Access Requests',
                'buttons' => [
                    ['action' => 'approve', 'label' => 'Approve School Access', 'icon' => 'fa-check', 'class' => 'bg-emerald-600 hover:bg-emerald-700 text-white', 'confirm' => 'Approve selected candidate job school access request(s)?'],
                    ['action' => 'decline', 'label' => 'Decline / Revoke', 'icon' => 'fa-times', 'class' => 'bg-rose-600 hover:bg-rose-700 text-white', 'confirm' => 'Decline/revoke selected job access request(s)?'],
                ],
            ])
        </div>
    @endif
@elseif(!$featureReady)
    <div class="bg-amber-50 border border-amber-200 rounded-2xl p-6 text-sm text-amber-800">
        School discovery &amp; access request tables are not migrated yet. Please run <code class="font-mono font-bold">php artisan migrate --force</code>.
    </div>
@else
    <div class="space-y-6">
        <!-- Status Filter KPI Cards -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
            @php
                $kpiCards = [
                    ['key' => null, 'label' => 'All Requests', 'count' => $stats['total'], 'color' => 'text-blue-600'],
                    ['key' => 'pending', 'label' => 'Pending Review', 'count' => $stats['pending'], 'color' => 'text-amber-600'],
                    ['key' => 'approved', 'label' => 'Approved', 'count' => $stats['approved'], 'color' => 'text-emerald-600'],
                    ['key' => 'partially_approved', 'label' => 'Partially Approved', 'count' => $stats['partially_approved'], 'color' => 'text-indigo-600'],
                    ['key' => 'declined', 'label' => 'Declined', 'count' => $stats['declined'], 'color' => 'text-rose-600'],
                ];
            @endphp
            @foreach($kpiCards as $kc)
                @php $isAct = $kc['key'] === null ? !request('status') : request('status') === $kc['key']; @endphp
                <a href="{{ request()->fullUrlWithQuery(['status' => $kc['key'], 'page' => null]) }}"
                   class="bg-white rounded-2xl border p-4 shadow-xs transition-all {{ $isAct ? 'border-blue-600 ring-2 ring-blue-500/20' : 'border-gray-100 hover:border-gray-300' }}">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-500">{{ $kc['label'] }}</p>
                    <p class="text-2xl font-black mt-1 {{ $kc['color'] }}">{{ $kc['count'] }}</p>
                </a>
            @endforeach
        </div>

        <!-- Requests Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-5 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                <form action="{{ route('admin.access-requests.index') }}" method="GET" class="flex flex-wrap items-center gap-2 flex-1 min-w-[260px]">
                    <div class="relative flex-1 min-w-[220px] max-w-md">
                        <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                        <input type="text" name="search" value="{{ request('search') }}"
                               placeholder="Search school name/email or candidate VPA ID/name/subject..."
                               class="w-full pl-9 pr-4 py-2 rounded-xl border border-gray-200 text-sm focus:border-blue-600 outline-none">
                    </div>

                    <select name="status" onchange="this.form.submit()" class="rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-700 bg-white outline-none">
                        <option value="">All Statuses</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="partially_approved" {{ request('status') === 'partially_approved' ? 'selected' : '' }}>Partially Approved</option>
                        <option value="declined" {{ request('status') === 'declined' ? 'selected' : '' }}>Declined</option>
                    </select>

                    <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer">
                        Filter
                    </button>
                    @if(request()->anyFilled(['search', 'status']))
                        <a href="{{ route('admin.access-requests.index') }}" class="px-3 py-2 rounded-xl text-xs font-semibold text-gray-500 hover:bg-gray-100">Reset</a>
                    @endif
                </form>

                <span class="text-xs text-gray-400 font-medium">
                    Showing {{ $requests->firstItem() ?? 0 }} to {{ $requests->lastItem() ?? 0 }} of {{ $requests->total() }}
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 text-sm">
                    <thead class="bg-gray-50 text-[11px] font-bold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-3 w-10 text-center">
                                <input type="checkbox" data-bulk-master="access-requests" onchange="AdminBulk.toggleAll('access-requests', this)"
                                       class="w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 cursor-pointer" title="Select All">
                            </th>
                            <th class="px-6 py-3 text-left">School / Institution</th>
                            <th class="px-6 py-3 text-left">Requested Candidate</th>
                            <th class="px-6 py-3 text-left">Requested &amp; Granted Fields</th>
                            <th class="px-6 py-3 text-left">Status &amp; Delivery</th>
                            <th class="px-6 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse($requests as $req)
                            @php
                                $schoolName = $req->school?->employerProfile?->school_name ?: ($req->school?->name ?? 'Unknown School');
                                $candProfile = $req->candidate?->profile;
                                $badgeClass = match ($req->status) {
                                    'approved' => 'bg-emerald-100 text-emerald-800',
                                    'partially_approved' => 'bg-indigo-100 text-indigo-800',
                                    'declined' => 'bg-rose-100 text-rose-800',
                                    default => 'bg-amber-100 text-amber-800',
                                };
                            @endphp
                            <tr class="hover:bg-gray-50/70 transition-colors">
                                <td class="px-4 py-4 align-top w-10 text-center">
                                    <input type="checkbox" value="{{ $req->id }}" data-bulk-cb="access-requests" onchange="AdminBulk.sync('access-requests', this)"
                                           class="w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 cursor-pointer">
                                </td>
                                <td class="px-6 py-4 align-top">
                                    <a href="{{ $req->school ? route('admin.schools.show', $req->school->id) : '#' }}" class="font-bold text-gray-900 hover:text-blue-600 block">
                                        {{ $schoolName }}
                                    </a>
                                    <div class="text-xs text-gray-500 mt-0.5">{{ $req->school?->email }}</div>
                                    <div class="text-[11px] text-gray-400 mt-0.5">Requested {{ $req->created_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</div>
                                </td>

                                <td class="px-6 py-4 align-top">
                                    <a href="{{ $req->candidate ? route('admin.crm.show', $req->candidate->id) : '#' }}" class="font-bold text-gray-900 hover:text-blue-600 block">
                                        {{ $req->candidate?->name ?? 'Unknown' }}
                                    </a>
                                    <div class="text-xs font-mono text-gray-500 mt-0.5">{{ $candProfile?->vpa_id ?? ('#' . $req->candidate_user_id) }}</div>
                                    <div class="text-xs text-gray-600 mt-0.5">{{ $candProfile?->category?->name ?? 'General' }} · {{ $candProfile?->subject?->name ?? 'General' }}</div>
                                </td>

                                <td class="px-6 py-4 align-top text-xs space-y-1.5">
                                    <div>
                                        <span class="text-[10px] font-bold uppercase text-gray-400">Requested:</span>
                                        <span class="text-gray-700">{{ implode(', ', $req->requestedPermissionLabels()) ?: 'All' }}</span>
                                    </div>
                                    @if(!empty($req->school_note))
                                        <div class="text-[11px] text-gray-500 italic max-w-xs truncate" title="{{ $req->school_note }}">"{{ $req->school_note }}"</div>
                                    @endif
                                    @if(!empty($req->grantedPermissionLabels()))
                                        <div class="flex flex-wrap gap-1 pt-0.5">
                                            @foreach($req->grantedPermissionLabels() as $gp)
                                                <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">{{ $gp }} ✓</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>

                                <td class="px-6 py-4 align-top text-xs space-y-1">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $badgeClass }}">
                                        {{ $req->statusLabel() }}
                                    </span>
                                    @if($req->isUnlockGranted())
                                        <div class="text-[11px] text-gray-600">Method: <strong>{{ ucfirst($req->delivery_method) }}</strong></div>
                                    @endif
                                    @if($req->email_sent_at)
                                        <div class="text-[10px] text-emerald-700">Emailed {{ $req->email_sent_at->timezone('Asia/Kolkata')->format('d M, h:i A') }}</div>
                                    @endif
                                </td>

                                <td class="px-6 py-4 align-top text-right whitespace-nowrap">
                                    <a href="{{ route('admin.access-requests.show', $req->id) }}"
                                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs">
                                        <i class="fas fa-sliders-h"></i> Review &amp; Grant Access
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-gray-400">
                                    No school profile access requests found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($requests->hasPages())
                <div class="p-4 border-t border-gray-100">{{ $requests->links() }}</div>
            @endif
        </div>

        @include('admin.partials.bulk-select', [
            'scope' => 'access-requests',
            'actionUrl' => route('admin.access-requests.bulk-action'),
            'itemLabel' => 'Access Requests',
            'buttons' => [
                ['action' => 'approve', 'label' => 'Approve Requested Fields', 'icon' => 'fa-check', 'class' => 'bg-emerald-600 hover:bg-emerald-700 text-white', 'confirm' => 'Approve requested fields on dashboard for selected access request(s)?'],
                ['action' => 'decline', 'label' => 'Decline', 'icon' => 'fa-times', 'class' => 'bg-rose-600 hover:bg-rose-700 text-white', 'confirm' => 'Decline selected access request(s)?'],
            ],
        ])

        <!-- Global Access & Request History Audit Log -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h3 class="text-base font-bold text-gray-900">
                    <i class="fas fa-clipboard-list text-blue-600 mr-2"></i>Recent Access &amp; Request History Log
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 text-xs">
                    <thead class="bg-gray-50 text-[10px] font-bold uppercase text-gray-500">
                        <tr>
                            <th class="px-5 py-2.5 text-left">When (IST)</th>
                            <th class="px-5 py-2.5 text-left">School</th>
                            <th class="px-5 py-2.5 text-left">Candidate</th>
                            <th class="px-5 py-2.5 text-left">Action</th>
                            <th class="px-5 py-2.5 text-left">Permissions / Method</th>
                            <th class="px-5 py-2.5 text-left">Actor / Note</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($recentLogs as $log)
                            <tr class="hover:bg-gray-50/60">
                                <td class="px-5 py-2.5 text-gray-500 whitespace-nowrap">{{ $log->created_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                                <td class="px-5 py-2.5 font-semibold text-gray-800">{{ $log->school?->employerProfile?->school_name ?: ($log->school?->name ?? 'N/A') }}</td>
                                <td class="px-5 py-2.5 font-medium text-gray-700">{{ $log->candidate?->name ?? 'N/A' }} ({{ $log->candidate?->profile?->vpa_id ?? '#' . $log->candidate_user_id }})</td>
                                <td class="px-5 py-2.5">
                                    <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-800 font-bold uppercase text-[10px]">{{ str_replace('_', ' ', $log->action) }}</span>
                                </td>
                                <td class="px-5 py-2.5 text-gray-600">
                                    {{ !empty($log->granted_permissions) ? implode(', ', $log->granted_permissions) : '—' }}
                                    @if($log->delivery_method) <span class="text-blue-600 font-semibold">({{ ucfirst($log->delivery_method) }})</span> @endif
                                </td>
                                <td class="px-5 py-2.5 text-gray-600">
                                    <span class="font-semibold">{{ $log->actor?->name ?? 'System' }}</span>
                                    @if($log->note) · <span class="italic text-gray-500">{{ $log->note }}</span> @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-6 text-center text-gray-400 italic">No access logs recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif
@endsection
