@extends('layouts.admin')

@php
    $statusParam = request('status');
    $isPendingView = $statusParam === 'pending';
    $title = match ($statusParam) {
        'pending' => 'Job Approvals',
        'rejected' => 'Rejected Jobs',
        'all' => 'All Jobs',
        default => 'Live Jobs',
    };
@endphp

@section('title', $title)

@section('actions')
    <a href="{{ route('admin.jobs.create') }}" class="px-4 py-2 bg-accent-blue text-white hover:bg-accent-blue-hover rounded-xl text-sm font-semibold shadow-lg shadow-accent-blue/30 transition-all flex items-center gap-2">
        <i class="fas fa-plus"></i> Post New Job
    </a>
@endsection

@section('content')

{{-- Analytics Cards --}}
<div class="text-xs font-bold uppercase tracking-wider text-text-dark/60 mb-3 flex items-center gap-2">
    <i class="fas fa-chart-bar text-accent-blue"></i> Jobs Summary
</div>
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
    <a href="{{ request()->fullUrlWithQuery(['status' => 'all', 'vacancy_status' => null, 'page' => null]) }}" class="bg-card-bg border {{ request('status') === 'all' ? 'border-blue-500 shadow-md ring-1 ring-blue-500' : 'border-card-border' }} rounded-xl p-4 shadow-sm flex flex-col items-center justify-center relative overflow-hidden group hover:border-blue-500 transition-all">
        <div class="absolute inset-0 bg-blue-500/5 group-hover:bg-blue-500/10 transition-colors"></div>
        <p class="text-[10px] text-text-dark/60 font-bold uppercase tracking-wider mb-1 relative z-10">Total Jobs</p>
        <h4 class="text-2xl font-extrabold text-blue-500 relative z-10">{{ $stats['total'] }}</h4>
    </a>
    <a href="{{ request()->fullUrlWithQuery(['status' => 'approved', 'vacancy_status' => null, 'page' => null]) }}" class="bg-card-bg border {{ (!request('status') || request('status') === 'approved') && !request('vacancy_status') ? 'border-green-500 shadow-md ring-1 ring-green-500' : 'border-card-border' }} rounded-xl p-4 shadow-sm flex flex-col items-center justify-center relative overflow-hidden group hover:border-green-500 transition-all">
        <div class="absolute inset-0 bg-green-500/5 group-hover:bg-green-500/10 transition-colors"></div>
        <p class="text-[10px] text-text-dark/60 font-bold uppercase tracking-wider mb-1 relative z-10">Live (Approved)</p>
        <h4 class="text-2xl font-extrabold text-green-500 relative z-10">{{ $stats['live'] }}</h4>
    </a>
    <a href="{{ request()->fullUrlWithQuery(['status' => 'pending', 'vacancy_status' => null, 'page' => null]) }}" class="bg-card-bg border {{ request('status') === 'pending' ? 'border-yellow-500 shadow-md ring-1 ring-yellow-500' : 'border-card-border' }} rounded-xl p-4 shadow-sm flex flex-col items-center justify-center relative overflow-hidden group hover:border-yellow-500 transition-all">
        <div class="absolute inset-0 bg-yellow-500/5 group-hover:bg-yellow-500/10 transition-colors"></div>
        <p class="text-[10px] text-text-dark/60 font-bold uppercase tracking-wider mb-1 relative z-10">Pending Review</p>
        <h4 class="text-2xl font-extrabold text-yellow-500 relative z-10">{{ $stats['pending'] }}</h4>
    </a>
    <a href="{{ request()->fullUrlWithQuery(['status' => 'rejected', 'vacancy_status' => null, 'page' => null]) }}" class="bg-card-bg border {{ request('status') === 'rejected' ? 'border-red-500 shadow-md ring-1 ring-red-500' : 'border-card-border' }} rounded-xl p-4 shadow-sm flex flex-col items-center justify-center relative overflow-hidden group hover:border-red-500 transition-all">
        <div class="absolute inset-0 bg-red-500/5 group-hover:bg-red-500/10 transition-colors"></div>
        <p class="text-[10px] text-text-dark/60 font-bold uppercase tracking-wider mb-1 relative z-10">Rejected</p>
        <h4 class="text-2xl font-extrabold text-red-500 relative z-10">{{ $stats['rejected'] }}</h4>
    </a>
</div>

{{-- Vacancy Lifecycle Status Filter Pills --}}
@php
    $vacancyCatalog = \App\Models\JobPost::vacancyStatusCatalog();
@endphp
<div class="flex flex-wrap items-center gap-2 mb-6">
    <span class="text-[11px] font-bold uppercase tracking-wider text-text-dark/50 mr-1 flex items-center gap-1.5">
        <i class="fas fa-layer-group text-accent-blue"></i> Vacancy Status:
    </span>
    @foreach($vacancyCatalog as $vKey => $vMeta)
        @php
            $isActiveVacancyChip = request('vacancy_status') === $vKey;
            $vCount = $vacancyStats[$vKey] ?? 0;
        @endphp
        <a href="{{ request()->fullUrlWithQuery(['status' => 'approved', 'vacancy_status' => $isActiveVacancyChip ? null : $vKey, 'page' => null]) }}"
           class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold border transition-all {{ $isActiveVacancyChip ? 'bg-slate-900 text-white border-slate-900 shadow-sm' : 'bg-card-bg text-text-main border-card-border hover:border-slate-400' }}">
            <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $vMeta['dot_hex'] }};"></span>
            <span>{{ $vMeta['label'] }}</span>
            <span class="px-1.5 py-0.5 rounded-md text-[10px] {{ $isActiveVacancyChip ? 'bg-white/20 text-white' : 'bg-secondary-bg text-text-dark/70' }}">{{ $vCount }}</span>
        </a>
    @endforeach
    @if(request('vacancy_status'))
        <a href="{{ request()->fullUrlWithQuery(['vacancy_status' => null, 'page' => null]) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-semibold text-rose-500 hover:bg-rose-500/10 transition-colors">
            <i class="fas fa-times-circle"></i> Clear Filter
        </a>
    @endif
</div>

{{-- Filter/Search Bar --}}
<div class="bg-card-bg rounded-t-2xl border-x border-t border-card-border p-4 flex flex-col sm:flex-row justify-between items-center gap-4">
    <div class="text-sm text-text-dark/50 font-medium">
        Showing {{ $jobs->firstItem() ?? 0 }} to {{ $jobs->lastItem() ?? 0 }} of {{ $jobs->total() }} entries
    </div>
    <form action="{{ route('admin.jobs.index') }}" method="GET" class="w-full sm:w-auto flex items-center relative gap-3">
        @if(request('status'))
            <input type="hidden" name="status" value="{{ request('status') }}">
        @endif
        @if(request('vacancy_status'))
            <input type="hidden" name="vacancy_status" value="{{ request('vacancy_status') }}">
        @endif
        
        <div class="relative w-full sm:w-72">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-text-dark/40 text-sm"></i>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search title or school..." 
                   class="w-full pl-9 pr-8 py-2 bg-secondary-bg border border-card-border rounded-xl text-sm text-text-main focus:outline-none focus:ring-2 focus:ring-accent-blue/50 focus:border-accent-blue transition-all">
            @if(request('search'))
                <a href="{{ route('admin.jobs.index', array_filter(['status' => request('status'), 'vacancy_status' => request('vacancy_status')])) }}" class="absolute right-3 top-1/2 -translate-y-1/2 text-text-dark/40 hover:text-red-400 transition-colors">
                    <i class="fas fa-times"></i>
                </a>
            @endif
        </div>
        <button type="submit" class="hidden sm:block px-4 py-2 bg-secondary-bg hover:bg-card-border border border-card-border text-text-main rounded-xl text-sm transition-colors">
            Filter
        </button>
    </form>
</div>

{{-- Data Table --}}
<div class="bg-card-bg rounded-b-2xl border border-card-border overflow-x-auto shadow-xl">
    <table class="w-full text-left border-collapse admin-table">
        <thead>
            <tr>
                @php
                    $route = 'admin.jobs.index';
                    $order = request('order') === 'asc' ? 'desc' : 'asc';
                @endphp
                <th class="w-10 text-center">
                    <input type="checkbox" data-bulk-master="jobs" onchange="AdminBulk.toggleAll('jobs', this)"
                           class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer" title="Select All">
                </th>
                <th>
                    <a href="{{ route($route, array_merge(request()->query(), ['sort_by' => 'title', 'order' => $order])) }}" class="flex items-center gap-2 hover:text-accent-blue transition-colors">
                        Job Title & School
                        @if(request('sort_by') === 'title')
                            <i class="fas fa-sort-{{ request('order') === 'asc' ? 'up' : 'down' }} text-accent-blue"></i>
                        @else
                            <i class="fas fa-sort text-text-dark/20"></i>
                        @endif
                    </a>
                </th>
                <th>Subject & Category</th>
                <th>Location</th>
                <th>
                    <a href="{{ route($route, array_merge(request()->query(), ['sort_by' => 'status', 'order' => $order])) }}" class="flex items-center gap-2 hover:text-accent-blue transition-colors">
                        Status
                        @if(request('sort_by') === 'status')
                            <i class="fas fa-sort-{{ request('order') === 'asc' ? 'up' : 'down' }} text-accent-blue"></i>
                        @else
                            <i class="fas fa-sort text-text-dark/20"></i>
                        @endif
                    </a>
                </th>
                <th>
                    <a href="{{ route($route, array_merge(request()->query(), ['sort_by' => 'created_at', 'order' => $order])) }}" class="flex items-center gap-2 hover:text-accent-blue transition-colors">
                        Posted On
                        @if(request('sort_by') === 'created_at' || !request('sort_by'))
                            <i class="fas fa-sort-{{ request('order') === 'asc' ? 'up' : 'down' }} text-accent-blue"></i>
                        @else
                            <i class="fas fa-sort text-text-dark/20"></i>
                        @endif
                    </a>
                </th>
                <th class="text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-card-border">
            @forelse($jobs as $job)
            <tr class="group">
                <td class="w-10 text-center">
                    <input type="checkbox" value="{{ $job->id }}" data-bulk-cb="jobs" onchange="AdminBulk.sync('jobs', this)"
                           class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer">
                </td>
                <td>
                    <div class="font-semibold text-text-main group-hover:text-accent-blue transition-colors flex items-center gap-1.5 flex-wrap">
                        <span>{{ $job->title ?? 'Untitled Job' }}</span>
                        <span class="text-xs font-mono font-bold text-accent-blue">({{ $job->job_code }})</span>
                    </div>
                    <div class="text-xs text-text-dark/50 flex items-center gap-1 mt-1">
                        <i class="fas fa-building text-[10px]"></i> {{ $job->school_name }}
                    </div>
                </td>
                <td>
                    <div class="text-sm text-text-main font-medium">{{ $job->subject?->name ?? 'N/A' }}</div>
                    <div class="text-[10px] text-text-dark/40 uppercase tracking-wider mt-1">{{ $job->category?->name ?? 'N/A' }}</div>
                </td>
                <td>
                    <div class="text-sm text-text-main flex items-center gap-1.5">
                        <i class="fas fa-map-marker-alt text-red-400"></i> {{ $job->city?->name ?? 'N/A' }}, {{ $job->state?->name ?? '' }}
                    </div>
                </td>
                <td>
                    <div class="flex flex-col items-start gap-1.5">
                        @if($job->status === 'approved')
                            @include('admin.jobs.partials.vacancy-status-control', ['job' => $job, 'mode' => 'inline'])
                        @elseif($job->status === 'pending')
                            <span class="bg-accent-yellow/10 text-accent-yellow px-2.5 py-1 rounded-lg text-[10px] font-bold border border-accent-yellow/20 uppercase tracking-wider flex items-center gap-1 w-max">
                                <i class="fas fa-clock"></i> Pending
                            </span>
                            @include('admin.jobs.partials.vacancy-status-control', ['job' => $job, 'mode' => 'inline'])
                        @else
                            <span class="bg-red-500/10 text-red-400 px-2.5 py-1 rounded-lg text-[10px] font-bold border border-red-500/20 uppercase tracking-wider flex items-center gap-1 w-max">
                                <i class="fas fa-times-circle"></i> Rejected
                            </span>
                            @include('admin.jobs.partials.vacancy-status-control', ['job' => $job, 'mode' => 'inline'])
                        @endif
                    </div>
                </td>
                <td class="text-text-dark/60 text-sm">
                    {{ $job->created_at->format('M d, Y') }}
                    <div class="text-[10px] text-text-dark/40 mt-0.5">{{ $job->created_at->diffForHumans() }}</div>
                </td>
                <td>
                    <div class="flex items-center justify-end gap-2">
                        <a href="{{ route('admin.jobs.create', ['school_name' => $job->school_name, 'contact_person' => $job->contact_person, 'email' => $job->email, 'phone' => $job->phone, 'state_id' => $job->state_id, 'city_id' => $job->city_id, 'retained_image' => $job->school_image, 'status' => $job->status]) }}" class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center hover:bg-emerald-500 hover:text-white transition-colors tooltip" title="Add Another Job for this School">
                            <i class="fas fa-plus text-xs"></i>
                        </a>
                        <a href="{{ route('admin.jobs.show', $job) }}" class="w-8 h-8 rounded-lg bg-accent-blue/10 text-accent-blue flex items-center justify-center hover:bg-accent-blue hover:text-white transition-colors tooltip" title="Review Job">
                            <i class="fas fa-eye text-xs"></i>
                        </a>
                        <a href="{{ route('admin.jobs.edit', $job) }}" class="w-8 h-8 rounded-lg bg-accent-yellow/10 text-accent-yellow flex items-center justify-center hover:bg-accent-yellow hover:text-white transition-colors tooltip" title="Edit Job">
                            <i class="fas fa-pen text-xs"></i>
                        </a>
                        
                        @if($job->status === 'pending')
                            <form action="{{ route('admin.jobs.approve', $job) }}" method="POST" class="inline">
                                @csrf
                                <input type="hidden" name="create_account" value="1">
                                <button type="submit" class="w-8 h-8 rounded-lg bg-green-500/10 text-green-500 flex items-center justify-center hover:bg-green-500 hover:text-white transition-colors tooltip" title="Approve & Generate Account">
                                    <i class="fas fa-check text-xs"></i>
                                </button>
                            </form>
                            <form action="{{ route('admin.jobs.reject', $job) }}" method="POST" class="inline" onsubmit="return confirm('Reject this job?');">
                                @csrf
                                <button type="submit" class="w-8 h-8 rounded-lg bg-red-500/10 text-red-400 flex items-center justify-center hover:bg-red-500 hover:text-white transition-colors tooltip" title="Reject">
                                    <i class="fas fa-times text-xs"></i>
                                </button>
                            </form>
                        @endif

                        <form action="{{ route('admin.jobs.destroy', $job) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to permanently delete this job?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-8 h-8 rounded-lg bg-red-500/10 text-red-400 flex items-center justify-center hover:bg-red-500 hover:text-white transition-colors tooltip" title="Delete">
                                <i class="fas fa-trash text-xs"></i>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="py-16 text-center">
                    <div class="w-16 h-16 bg-secondary-bg rounded-2xl flex items-center justify-center text-text-dark/20 text-3xl mx-auto mb-4 border border-card-border">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <p class="text-text-main font-bold text-lg mb-1">No jobs found</p>
                    <p class="text-text-dark/40 text-sm">
                        {{ $isPendingView ? "There are currently no job queries awaiting your approval." : "Try adjusting your search criteria." }}
                    </p>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- Pagination --}}
@if($jobs->hasPages())
<div class="mt-6 flex justify-end">
    {{ $jobs->links('pagination::tailwind') }}
</div>
@endif

@include('admin.partials.bulk-select', [
    'scope' => 'jobs',
    'actionUrl' => route('admin.jobs.bulk-action'),
    'itemLabel' => 'Jobs',
    'statusOptions' => [
        'vacancy_live' => 'Vacancy: Live / Active',
        'vacancy_under_review' => 'Vacancy: Under Review',
        'vacancy_interview_ongoing' => 'Vacancy: Interview Ongoing',
        'vacancy_on_hold' => 'Vacancy: On Hold',
        'vacancy_hired_filled' => 'Vacancy: Hired / Filled',
        'vacancy_reopen' => 'Reopen Vacancy',
    ],
    'buttons' => [
        ['action' => 'approve', 'label' => 'Approve & Generate Account', 'icon' => 'fa-check', 'class' => 'bg-emerald-600 hover:bg-emerald-700 text-white', 'confirm' => 'Approve selected job(s) and auto-generate employer accounts if missing?'],
        ['action' => 'reject', 'label' => 'Reject', 'icon' => 'fa-times', 'class' => 'bg-amber-600 hover:bg-amber-700 text-white', 'confirm' => 'Reject selected job(s)?'],
        ['action' => 'delete', 'label' => 'Delete', 'icon' => 'fa-trash-alt', 'class' => 'bg-rose-600 hover:bg-rose-700 text-white', 'confirm' => 'Permanently delete selected job(s)? This cannot be undone.'],
    ],
])

@endsection
