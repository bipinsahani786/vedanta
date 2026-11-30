@extends('layouts.admin')

@section('title', 'Job Applications')
@section('subtitle', 'Track and manage candidate applications for job posts.')

@section('content')

{{-- Analytics Cards --}}
<div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-4 mb-6">
    <a href="{{ request()->fullUrlWithQuery(['status' => null, 'page' => null]) }}" class="bg-card-bg border {{ request('status') === null ? 'border-blue-500 shadow-md ring-1 ring-blue-500' : 'border-card-border' }} rounded-xl p-4 shadow-sm flex flex-col items-center justify-center relative overflow-hidden group hover:border-blue-500 transition-all">
        <div class="absolute inset-0 bg-blue-500/5 group-hover:bg-blue-500/10 transition-colors"></div>
        <p class="text-[10px] text-text-dark/60 font-bold uppercase tracking-wider mb-1 relative z-10">Total Apps</p>
        <h4 class="text-2xl font-extrabold text-blue-500 relative z-10">{{ $stats['total'] }}</h4>
    </a>
    <a href="{{ request()->fullUrlWithQuery(['status' => 'applied', 'page' => null]) }}" class="bg-card-bg border {{ request('status') === 'applied' ? 'border-gray-500 shadow-md ring-1 ring-gray-500' : 'border-card-border' }} rounded-xl p-4 shadow-sm flex flex-col items-center justify-center relative overflow-hidden group hover:border-gray-500 transition-all">
        <div class="absolute inset-0 bg-gray-500/5 group-hover:bg-gray-500/10 transition-colors"></div>
        <p class="text-[10px] text-text-dark/60 font-bold uppercase tracking-wider mb-1 relative z-10">New (Applied)</p>
        <h4 class="text-2xl font-extrabold text-gray-500 relative z-10">{{ $stats['applied'] }}</h4>
    </a>
    <a href="{{ request()->fullUrlWithQuery(['status' => 'interviewed', 'page' => null]) }}" class="bg-card-bg border {{ request('status') === 'interviewed' ? 'border-indigo-500 shadow-md ring-1 ring-indigo-500' : 'border-card-border' }} rounded-xl p-4 shadow-sm flex flex-col items-center justify-center relative overflow-hidden group hover:border-indigo-500 transition-all">
        <div class="absolute inset-0 bg-indigo-500/5 group-hover:bg-indigo-500/10 transition-colors"></div>
        <p class="text-[10px] text-text-dark/60 font-bold uppercase tracking-wider mb-1 relative z-10 text-center">Interview</p>
        <h4 class="text-2xl font-extrabold text-indigo-500 relative z-10">{{ $stats['interviewed'] }}</h4>
    </a>
    <a href="{{ request()->fullUrlWithQuery(['status' => 'shortlisted', 'page' => null]) }}" class="bg-card-bg border {{ request('status') === 'shortlisted' ? 'border-purple-500 shadow-md ring-1 ring-purple-500' : 'border-card-border' }} rounded-xl p-4 shadow-sm flex flex-col items-center justify-center relative overflow-hidden group hover:border-purple-500 transition-all">
        <div class="absolute inset-0 bg-purple-500/5 group-hover:bg-purple-500/10 transition-colors"></div>
        <p class="text-[10px] text-text-dark/60 font-bold uppercase tracking-wider mb-1 relative z-10">Forwarded</p>
        <h4 class="text-2xl font-extrabold text-purple-500 relative z-10">{{ $stats['shortlisted'] }}</h4>
    </a>
    <a href="{{ request()->fullUrlWithQuery(['status' => 'hold', 'page' => null]) }}" class="bg-card-bg border {{ request('status') === 'hold' ? 'border-amber-500 shadow-md ring-1 ring-amber-500' : 'border-card-border' }} rounded-xl p-4 shadow-sm flex flex-col items-center justify-center relative overflow-hidden group hover:border-amber-500 transition-all">
        <div class="absolute inset-0 bg-amber-500/5 group-hover:bg-amber-500/10 transition-colors"></div>
        <p class="text-[10px] text-text-dark/60 font-bold uppercase tracking-wider mb-1 relative z-10">On Hold</p>
        <h4 class="text-2xl font-extrabold text-amber-500 relative z-10">{{ $stats['hold'] }}</h4>
    </a>
    <a href="{{ request()->fullUrlWithQuery(['status' => 'hired', 'page' => null]) }}" class="bg-card-bg border {{ request('status') === 'hired' ? 'border-green-500 shadow-md ring-1 ring-green-500' : 'border-card-border' }} rounded-xl p-4 shadow-sm flex flex-col items-center justify-center relative overflow-hidden group hover:border-green-500 transition-all">
        <div class="absolute inset-0 bg-green-500/5 group-hover:bg-green-500/10 transition-colors"></div>
        <p class="text-[10px] text-text-dark/60 font-bold uppercase tracking-wider mb-1 relative z-10">Hired</p>
        <h4 class="text-2xl font-extrabold text-green-500 relative z-10">{{ $stats['hired'] }}</h4>
    </a>
    <a href="{{ request()->fullUrlWithQuery(['status' => 'rejected', 'page' => null]) }}" class="bg-card-bg border {{ request('status') === 'rejected' ? 'border-red-500 shadow-md ring-1 ring-red-500' : 'border-card-border' }} rounded-xl p-4 shadow-sm flex flex-col items-center justify-center relative overflow-hidden group hover:border-red-500 transition-all">
        <div class="absolute inset-0 bg-red-500/5 group-hover:bg-red-500/10 transition-colors"></div>
        <p class="text-[10px] text-text-dark/60 font-bold uppercase tracking-wider mb-1 relative z-10">Rejected</p>
        <h4 class="text-2xl font-extrabold text-red-500 relative z-10">{{ $stats['rejected'] }}</h4>
    </a>
</div>

<div class="bg-card-bg rounded-t-2xl border-x border-t border-card-border p-4">
    <form action="{{ route('admin.applications.index') }}" method="GET" class="flex flex-col md:flex-row gap-4">
        <div class="flex-1 relative">
            <i class="fas fa-search absolute left-3 top-3 text-text-dark/40 text-sm"></i>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search candidate or job title..." 
                   class="w-full pl-9 pr-4 py-2.5 bg-secondary-bg border border-card-border rounded-xl text-sm text-text-main focus:outline-none focus:ring-2 focus:ring-accent-blue/50 focus:border-accent-blue transition-all">
        </div>
        <div class="w-full md:w-48">
            <select name="status" class="w-full bg-secondary-bg border border-card-border rounded-xl px-3 py-2.5 text-sm text-text-main focus:border-accent-blue focus:outline-none">
                <option value="">All Statuses</option>
                <option value="applied" {{ request('status') == 'applied' ? 'selected' : '' }}>New (Applied)</option>
                <option value="interviewed" {{ request('status') == 'interviewed' ? 'selected' : '' }}>Shortlisted (Scheduled Interview)</option>
                <option value="shortlisted" {{ request('status') == 'shortlisted' ? 'selected' : '' }}>Forwarded</option>
                <option value="hold" {{ request('status') == 'hold' ? 'selected' : '' }}>On Hold</option>
                <option value="hired" {{ request('status') == 'hired' ? 'selected' : '' }}>Selected (Hired)</option>
                <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
            </select>
        </div>
        <button type="submit" class="bg-accent-blue text-white rounded-xl px-6 py-2.5 text-sm font-bold shadow hover:bg-accent-blue-hover transition-colors">
            Filter
        </button>
        @if(request()->anyFilled(['search', 'status']))
            <a href="{{ route('admin.applications.index') }}" class="flex items-center justify-center px-4 py-2 text-text-dark/40 hover:text-red-400 transition-colors text-sm font-bold">
                Clear
            </a>
        @endif
    </form>
</div>

<div class="bg-card-bg rounded-b-2xl border border-card-border overflow-x-auto shadow-xl mb-6">
    <table class="w-full text-left border-collapse admin-table">
        <thead>
            <tr>
                <th class="w-10 text-center">
                    <input type="checkbox" data-bulk-master="applications" onchange="AdminBulk.toggleAll('applications', this)"
                           class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer" title="Select All">
                </th>
                <th>Candidate</th>
                <th>Job Post (School)</th>
                <th>Status</th>
                <th>Remarks</th>
                <th>Date Applied</th>
                <th class="text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-card-border">
            @forelse($applications as $app)
            <tr class="group">
                <td class="w-10 text-center">
                    <input type="checkbox" value="{{ $app->id }}" data-bulk-cb="applications" onchange="AdminBulk.sync('applications', this)"
                           class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer">
                </td>
                <td>
                    <div class="font-semibold text-text-main group-hover:text-accent-blue transition-colors">{{ $app->candidate->name }}</div>
                    <div class="text-xs text-text-dark/50">{{ $app->candidate->email }}</div>
                    <div class="text-[10px] text-text-dark/40 mt-1">
                        <a href="{{ route('admin.crm.show', $app->candidate->id) }}" class="text-accent-blue hover:underline font-semibold">View Details</a>
                    </div>
                </td>
                <td>
                    <div class="font-semibold text-text-main truncate max-w-[240px]" title="{{ $app->jobPost->title ?? 'N/A' }}">
                        {{ $app->jobPost->title ?? 'N/A' }}
                        @if($app->jobPost)
                            <span class="text-xs font-mono font-bold text-accent-blue ml-1">({{ $app->jobPost->job_code }})</span>
                        @endif
                    </div>
                    <div class="text-xs text-text-dark/50">{{ $app->jobPost->user->name ?? 'Unknown School' }}</div>
                </td>
                <td>
                    @if($app->status === 'applied')
                        <span class="bg-text-dark/10 text-text-dark px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider">New</span>
                    @elseif($app->status === 'interviewed')
                        <span class="bg-indigo-500/10 text-indigo-500 px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider">Shortlisted (Interview)</span>
                    @elseif($app->status === 'shortlisted')
                        <span class="bg-accent-blue/10 text-accent-blue px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider">Forwarded</span>
                    @elseif($app->status === 'hold')
                        <span class="bg-amber-500/10 text-amber-500 px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider">On Hold</span>
                    @elseif($app->status === 'hired')
                        <span class="bg-green-500/10 text-green-400 px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider">Selected</span>
                    @elseif($app->status === 'rejected')
                        <span class="bg-red-500/10 text-red-500 px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider">Rejected</span>
                    @endif
                </td>
                <td class="max-w-[200px]">
                    @if($app->remarks)
                        <p class="text-xs text-text-dark/70 truncate" title="{{ $app->remarks }}">{{ $app->remarks }}</p>
                    @else
                        <span class="text-text-dark/30 text-xs italic">No remarks</span>
                    @endif
                </td>
                <td class="text-text-dark/60 text-sm">
                    {{ $app->created_at->format('M d, Y') }}
                </td>
                <td class="text-right py-3 pr-4">
                    <div class="flex items-center justify-end gap-2">
                        @if($app->remarks)
                            <form action="{{ route('admin.applications.share-review', $app->id) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" onclick="return confirm('Share this review/remarks with the candidate via email?')" class="px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-600 border border-indigo-100 hover:border-indigo-300 hover:bg-indigo-100 text-[10px] font-bold uppercase tracking-wider transition-colors" title="Share Review with Candidate">
                                    <i class="fas fa-share mr-1"></i> Share Review
                                </button>
                            </form>
                        @endif
                        <button type="button" onclick="openStatusModal({{ $app->id }}, '{{ $app->status }}', '{{ addslashes($app->remarks ?? '') }}', '{{ $app->interview_date ? $app->interview_date->format('Y-m-d\TH:i') : '' }}', '{{ addslashes($app->interview_link ?? '') }}')" class="px-3 py-1.5 rounded-lg bg-secondary-bg text-text-main border border-card-border hover:border-accent-blue hover:text-accent-blue text-xs font-semibold transition-colors">
                            Update Status
                        </button>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="py-16 text-center">
                    <p class="text-text-main font-bold text-lg mb-1">No applications found</p>
                    <p class="text-text-dark/40 text-sm">Try adjusting your search criteria.</p>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($applications->hasPages())
<div class="mt-4">
    {{ $applications->links('pagination::tailwind') }}
</div>
@endif

@include('admin.partials.bulk-select', [
    'scope' => 'applications',
    'actionUrl' => route('admin.applications.bulk-action'),
    'itemLabel' => 'Applications',
    'statusOptions' => [
        'applied' => 'New (Applied)',
        'interviewed' => 'Shortlisted (Scheduled Interview)',
        'shortlisted' => 'Forwarded to School',
        'hold' => 'On Hold',
        'hired' => 'Selected (Hired)',
        'rejected' => 'Rejected',
    ],
    'buttons' => [
        ['action' => 'delete', 'label' => 'Delete', 'icon' => 'fa-trash-alt', 'class' => 'bg-rose-600 hover:bg-rose-700 text-white', 'confirm' => 'Permanently delete selected application(s)? This cannot be undone.'],
    ],
])

<!-- Update Status Modal -->
<div id="statusModal" class="fixed inset-0 z-50 hidden" style="background-color: rgba(0,0,0,0.5);">
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="bg-card-bg rounded-2xl border border-card-border w-full max-w-md shadow-2xl overflow-hidden">
            <div class="px-6 py-4 border-b border-card-border flex justify-between items-center bg-secondary-bg/30">
                <h3 class="font-bold text-text-main">Update Application Status</h3>
                <button type="button" onclick="closeStatusModal()" class="text-text-dark/50 hover:text-red-400 transition-colors">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="statusForm" method="POST" action="">
                @csrf
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-text-main mb-2">Status</label>
                        <select name="status" id="modal_status" onchange="toggleScheduleFields()" class="w-full bg-secondary-bg border border-card-border rounded-xl px-4 py-3 text-sm text-text-main focus:border-accent-blue focus:outline-none">
                            <option value="applied">New (Applied)</option>
                            <option value="interviewed">Shortlisted (Scheduled Interview)</option>
                            <option value="shortlisted">Forwarded to School</option>
                            <option value="hold">On Hold</option>
                            <option value="hired">Selected (Hired)</option>
                            <option value="rejected">Rejected</option>
                        </select>
                        <p class="text-xs text-text-dark/50 mt-2"><i class="fas fa-info-circle text-accent-blue"></i> Note: Marking as "Shortlisted (Scheduled Interview)" or "Forwarded to School" opens interview scheduling and notifies the candidate.</p>
                    </div>

                    <div id="scheduleFields" class="hidden space-y-4 p-4 border border-accent-blue/30 bg-accent-blue/5 rounded-xl">
                        <h4 class="font-bold text-sm text-accent-blue flex items-center gap-2">
                            <i class="fas fa-calendar-alt"></i> Interview Schedule (Optional)
                        </h4>
                        <div>
                            <label class="block text-xs font-semibold text-text-main mb-1">Date & Time</label>
                            <input type="datetime-local" name="interview_date" id="modal_interview_date" class="w-full bg-secondary-bg border border-card-border rounded-xl px-3 py-2 text-sm text-text-main focus:border-accent-blue focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-main mb-1">Meeting Link / Location</label>
                            <input type="text" name="interview_link" id="modal_interview_link" placeholder="e.g. Google Meet link or Address" class="w-full bg-secondary-bg border border-card-border rounded-xl px-3 py-2 text-sm text-text-main focus:border-accent-blue focus:outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-text-main mb-2">School Remarks (Optional)</label>
                        <textarea name="remarks" id="modal_remarks" rows="3" class="w-full bg-secondary-bg border border-card-border rounded-xl px-4 py-3 text-sm text-text-main focus:border-accent-blue focus:outline-none placeholder-text-dark/30" placeholder="e.g. Needs to improve communication skills, or Selected for a salary of 20k"></textarea>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-card-border bg-secondary-bg/30 flex justify-end gap-3">
                    <button type="button" onclick="closeStatusModal()" class="px-4 py-2 rounded-xl text-sm font-bold text-text-dark hover:bg-card-border/50 transition-colors">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-sm font-bold bg-accent-blue text-white shadow hover:bg-accent-blue-hover transition-colors">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openStatusModal(id, currentStatus, currentRemarks, interviewDate, interviewLink) {
        document.getElementById('statusModal').classList.remove('hidden');
        document.getElementById('modal_status').value = currentStatus;
        document.getElementById('modal_remarks').value = currentRemarks;
        document.getElementById('modal_interview_date').value = interviewDate;
        document.getElementById('modal_interview_link').value = interviewLink;
        document.getElementById('statusForm').action = `/admin/applications/${id}/status`;
        toggleScheduleFields();
    }

    function toggleScheduleFields() {
        const status = document.getElementById('modal_status').value;
        const scheduleFields = document.getElementById('scheduleFields');
        if (status === 'interviewed' || status === 'shortlisted') {
            scheduleFields.classList.remove('hidden');
        } else {
            scheduleFields.classList.add('hidden');
        }
    }

    function closeStatusModal() {
        document.getElementById('statusModal').classList.add('hidden');
    }
</script>

@endsection
