@extends('layouts.admin')

@section('title', 'Follow-ups Schedule')
@section('subtitle', 'See everyone you need to follow up with today, overdue calls, upcoming dates, and support leads in one place.')

@section('content')
@if(session('success'))
    <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-medium">
        {{ session('success') }}
    </div>
@endif

<div class="space-y-6">
    {{-- KPI Quick Filter Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <a href="{{ route('admin.follow-ups.index', ['filter' => 'today', 'type' => $type]) }}"
           class="bg-white rounded-2xl border p-4 shadow-xs transition-all {{ $filter === 'today' ? 'border-amber-500 ring-2 ring-amber-400/25' : 'border-gray-100 hover:border-amber-300' }}">
            <p class="text-[10px] font-bold uppercase tracking-wider text-amber-600">Today's Follow-ups</p>
            <p class="text-2xl font-black text-amber-600 mt-1">{{ $stats['today'] }}</p>
            <p class="text-[11px] text-gray-400 mt-0.5">{{ \Carbon\Carbon::parse($today)->format('d M Y') }}</p>
        </a>
        <a href="{{ route('admin.follow-ups.index', ['filter' => 'overdue', 'type' => $type]) }}"
           class="bg-white rounded-2xl border p-4 shadow-xs transition-all {{ $filter === 'overdue' ? 'border-rose-500 ring-2 ring-rose-400/25' : 'border-gray-100 hover:border-rose-300' }}">
            <p class="text-[10px] font-bold uppercase tracking-wider text-rose-600">Overdue</p>
            <p class="text-2xl font-black text-rose-600 mt-1">{{ $stats['overdue'] }}</p>
            <p class="text-[11px] text-gray-400 mt-0.5">Pending from earlier</p>
        </a>
        <a href="{{ route('admin.follow-ups.index', ['filter' => 'upcoming', 'type' => $type]) }}"
           class="bg-white rounded-2xl border p-4 shadow-xs transition-all {{ $filter === 'upcoming' ? 'border-blue-500 ring-2 ring-blue-400/25' : 'border-gray-100 hover:border-blue-300' }}">
            <p class="text-[10px] font-bold uppercase tracking-wider text-blue-600">Upcoming</p>
            <p class="text-2xl font-black text-blue-600 mt-1">{{ $stats['upcoming'] }}</p>
            <p class="text-[11px] text-gray-400 mt-0.5">Future dates</p>
        </a>
        <a href="{{ route('admin.follow-ups.index', ['filter' => 'closed', 'type' => $type]) }}"
           class="bg-white rounded-2xl border p-4 shadow-xs transition-all {{ $filter === 'closed' ? 'border-emerald-500 ring-2 ring-emerald-400/25' : 'border-gray-100 hover:border-emerald-300' }}">
            <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Completed</p>
            <p class="text-2xl font-black text-emerald-600 mt-1">{{ $stats['closed'] }}</p>
            <p class="text-[11px] text-gray-400 mt-0.5">Closed follow-ups</p>
        </a>
    </div>

    {{-- Filters & Custom Date Picker --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
            <form action="{{ route('admin.follow-ups.index') }}" method="GET" class="flex flex-wrap items-center gap-2 flex-1">
                <input type="hidden" name="filter" value="{{ $filter === 'date' ? 'today' : $filter }}">

                <div class="relative flex-1 min-w-[200px] max-w-xs">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Name, phone, VPA ID, notes..."
                           class="w-full pl-8 pr-3 py-2 rounded-xl border border-gray-200 text-sm focus:border-blue-600 outline-none">
                </div>

                <input type="date" name="date" value="{{ $customDate }}"
                       class="rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-700 outline-none focus:border-blue-600"
                       title="Pick a specific date">

                <select name="type" onchange="this.form.submit()" class="rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-700 bg-white outline-none">
                    <option value="all" {{ $type === 'all' ? 'selected' : '' }}>All (Candidates + Leads)</option>
                    <option value="candidate" {{ $type === 'candidate' ? 'selected' : '' }}>Candidates Only</option>
                    <option value="lead" {{ $type === 'lead' ? 'selected' : '' }}>Support Leads Only</option>
                </select>

                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer">
                    Apply
                </button>
                <a href="{{ route('admin.follow-ups.index', ['filter' => 'all']) }}" class="px-3 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold">
                    All Open
                </a>
                @if($search !== '' || $customDate !== '' || $type !== 'all')
                    <a href="{{ route('admin.follow-ups.index') }}" class="px-3 py-2 rounded-xl text-xs font-semibold text-gray-500 hover:bg-gray-100">Reset</a>
                @endif
            </form>

            <span class="text-xs font-semibold text-gray-500">{{ $items->count() }} item(s)</span>
        </div>

        {{-- Follow-ups Table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 text-sm">
                <thead class="bg-gray-50 text-[11px] font-bold uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Person &amp; Type</th>
                        <th class="px-5 py-3 text-left">Contact</th>
                        <th class="px-5 py-3 text-left">Scheduled For</th>
                        <th class="px-5 py-3 text-left">Notes / Next Action</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($items as $item)
                        @php
                            $bucketClass = match ($item->bucket) {
                                'overdue' => 'bg-rose-100 text-rose-800 border-rose-200',
                                'today' => 'bg-amber-100 text-amber-800 border-amber-200',
                                'closed' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                default => 'bg-blue-100 text-blue-800 border-blue-200',
                            };
                        @endphp
                        <tr class="hover:bg-gray-50/70 transition-colors">
                            <td class="px-5 py-4 align-top">
                                <a href="{{ $item->target_url }}" class="font-bold text-gray-900 hover:text-blue-600 block">
                                    {{ $item->name }}
                                </a>
                                <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $item->kind === 'candidate' ? 'bg-indigo-50 text-indigo-700' : 'bg-teal-50 text-teal-700' }}">
                                        {{ $item->kind === 'candidate' ? 'Candidate' : 'Support Lead' }}
                                    </span>
                                    <span class="text-[11px] font-mono text-gray-500">{{ $item->subtitle }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-4 align-top text-xs space-y-1.5">
                                @if($item->phone)
                                    <div class="font-semibold text-gray-800">{{ $item->phone }}</div>
                                    <div class="flex items-center gap-1.5">
                                        <a href="tel:{{ $item->phone }}" class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold text-[10px]">
                                            <i class="fas fa-phone-alt mr-1"></i>Call
                                        </a>
                                        @if($item->wa_phone)
                                            <a href="https://wa.me/{{ $item->wa_phone }}" target="_blank" class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-bold text-[10px]">
                                                <i class="fab fa-whatsapp mr-1"></i>WhatsApp
                                            </a>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-gray-400">No phone</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 align-top whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $bucketClass }}">
                                    {{ ucfirst($item->bucket) }}
                                </span>
                                <div class="text-xs font-semibold text-gray-700 mt-1">{{ $item->scheduled_label }}</div>
                                <div class="text-[10px] text-gray-400 mt-0.5">By {{ $item->admin_name }}</div>
                            </td>
                            <td class="px-5 py-4 align-top text-xs text-gray-700 max-w-xs">
                                @if($item->next_action)
                                    <div class="font-bold text-gray-900 mb-0.5">{{ $item->next_action }}</div>
                                @endif
                                <div class="leading-relaxed">{{ $item->notes ?: '—' }}</div>
                            </td>
                            <td class="px-5 py-4 align-top text-right whitespace-nowrap">
                                <div class="inline-flex flex-col items-end gap-1.5">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if($item->status !== 'closed')
                                            <form action="{{ route('admin.follow-ups.close', ['type' => $item->kind, 'id' => $item->id]) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer">
                                                    <i class="fas fa-check mr-1"></i>Mark Done
                                                </button>
                                            </form>
                                        @endif
                                        <a href="{{ $item->target_url }}" class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 text-[11px] font-bold">
                                            Open
                                        </a>
                                    </div>
                                    <form action="{{ route('admin.follow-ups.reschedule', ['type' => $item->kind, 'id' => $item->id]) }}" method="POST" class="inline-flex items-center gap-1">
                                        @csrf
                                        <input type="date" name="follow_up_date" value="{{ $item->scheduled_date }}" required
                                               class="rounded-lg border border-gray-200 px-2 py-1 text-[10px] text-gray-700 outline-none">
                                        <button type="submit" class="px-2 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-[10px] font-bold cursor-pointer">
                                            Move Date
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-gray-400">
                                <i class="fas fa-calendar-check text-3xl text-emerald-300 mb-2 block"></i>
                                @if($filter === 'today')
                                    No follow-ups scheduled for today ({{ \Carbon\Carbon::parse($today)->format('d M Y') }}).
                                @elseif($filter === 'date')
                                    No follow-ups scheduled for {{ \Carbon\Carbon::parse($customDate)->format('d M Y') }}.
                                @else
                                    No follow-ups found for this filter.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
