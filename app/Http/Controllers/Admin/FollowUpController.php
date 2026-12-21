<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CrmFollowUp;
use App\Models\LeadFollowUp;
use App\Support\AdminSearchHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class FollowUpController extends Controller
{
    public function index(Request $request)
    {
        $tz = 'Asia/Kolkata';
        $today = Carbon::now($tz)->toDateString();
        $filter = (string) $request->input('filter', 'today');
        $customDate = trim((string) $request->input('date', ''));
        $type = (string) $request->input('type', 'all');
        $search = AdminSearchHelper::term($request->input('search', ''));

        if ($customDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $customDate)) {
            $filter = 'date';
        }

        if (! in_array($filter, ['today', 'overdue', 'upcoming', 'all', 'closed', 'date'], true)) {
            $filter = 'today';
        }

        $stats = [
            'today' => 0,
            'overdue' => 0,
            'upcoming' => 0,
            'closed' => 0,
        ];

        $items = new Collection();

        // Candidate CRM Follow-ups
        if (Schema::hasTable('crm_follow_ups')) {
            $hasAtCol = Schema::hasColumn('crm_follow_ups', 'follow_up_at');
            $crmBase = CrmFollowUp::with(['candidate.profile', 'admin'])
                ->where(function ($q) use ($hasAtCol) {
                    $q->whereNotNull('follow_up_date');
                    if ($hasAtCol) {
                        $q->orWhereNotNull('follow_up_at');
                    }
                });

            $crmAll = $crmBase->get();
            foreach ($crmAll as $fu) {
                $dt = $fu->scheduled_date_time?->copy()->timezone($tz);
                $fuDate = $dt ? $dt->toDateString() : ($fu->follow_up_date ? Carbon::parse($fu->follow_up_date)->toDateString() : null);
                if (! $fuDate) {
                    continue;
                }

                if ($fu->status === 'closed') {
                    $stats['closed']++;
                } elseif ($fuDate === $today) {
                    $stats['today']++;
                } elseif ($fuDate < $today) {
                    $stats['overdue']++;
                } else {
                    $stats['upcoming']++;
                }

                if ($type !== 'all' && $type !== 'candidate') {
                    continue;
                }

                if (! $this->matchesFilter($fu->status, $fuDate, $today, $filter, $customDate)) {
                    continue;
                }

                $cand = $fu->candidate;
                $profile = $cand?->profile;
                $phoneDigits = preg_replace('/\D+/', '', (string) ($cand?->phone ?? '')) ?: '';
                if (strlen($phoneDigits) === 10) {
                    $phoneDigits = '91' . $phoneDigits;
                }

                $haystack = mb_strtolower(implode(' ', [
                    $cand?->name ?? '',
                    $cand?->email ?? '',
                    $cand?->phone ?? '',
                    $profile?->vpa_id ?? '',
                    $fu->notes ?? '',
                    $fu->next_action ?? '',
                ]));

                if ($search !== '' && ! $this->matchesSearch($haystack, (string) ($cand?->phone ?? ''), $search)) {
                    continue;
                }

                $items->push((object) [
                    'kind' => 'candidate',
                    'id' => $fu->id,
                    'status' => $fu->status,
                    'name' => $cand?->name ?? ('Candidate #' . $fu->candidate_id),
                    'subtitle' => $profile?->vpa_id ?? ('#' . $fu->candidate_id),
                    'phone' => $cand?->phone,
                    'wa_phone' => $phoneDigits,
                    'email' => $cand?->email,
                    'notes' => $fu->notes,
                    'next_action' => $fu->next_action ?? null,
                    'scheduled_date' => $fuDate,
                    'scheduled_label' => $dt ? $dt->format('d M Y, h:i A') . ' IST' : Carbon::parse($fuDate)->format('d M Y'),
                    'sort_key' => $fuDate . ' ' . ($dt ? $dt->format('H:i:s') : '09:00:00'),
                    'admin_name' => $fu->admin?->name ?? 'Admin',
                    'target_url' => $cand ? route('admin.crm.show', $cand->id) . '#follow-ups-section' : '#',
                    'bucket' => $fu->status === 'closed' ? 'closed' : ($fuDate < $today ? 'overdue' : ($fuDate === $today ? 'today' : 'upcoming')),
                ]);
            }
        }

        // Support Lead Follow-ups
        if (Schema::hasTable('lead_follow_ups')) {
            $leadAll = LeadFollowUp::with(['lead', 'admin'])
                ->whereNotNull('follow_up_date')
                ->get();

            foreach ($leadAll as $lfu) {
                $fuDate = Carbon::parse($lfu->follow_up_date)->toDateString();
                $status = ($lfu->lead?->status === 'closed') ? 'closed' : 'open';

                if ($status === 'closed') {
                    $stats['closed']++;
                } elseif ($fuDate === $today) {
                    $stats['today']++;
                } elseif ($fuDate < $today) {
                    $stats['overdue']++;
                } else {
                    $stats['upcoming']++;
                }

                if ($type !== 'all' && $type !== 'lead') {
                    continue;
                }

                if (! $this->matchesFilter($status, $fuDate, $today, $filter, $customDate)) {
                    continue;
                }

                $lead = $lfu->lead;
                $phoneDigits = preg_replace('/\D+/', '', (string) ($lead?->phone ?? '')) ?: '';
                if (strlen($phoneDigits) === 10) {
                    $phoneDigits = '91' . $phoneDigits;
                }

                $haystack = mb_strtolower(implode(' ', [
                    $lead?->name ?? '',
                    $lead?->email ?? '',
                    $lead?->phone ?? '',
                    $lfu->notes ?? '',
                ]));

                if ($search !== '' && ! $this->matchesSearch($haystack, (string) ($lead?->phone ?? ''), $search)) {
                    continue;
                }

                $items->push((object) [
                    'kind' => 'lead',
                    'id' => $lfu->id,
                    'status' => $status,
                    'name' => $lead?->name ?? ('Lead #' . $lfu->lead_id),
                    'subtitle' => 'Support Lead #' . $lfu->lead_id,
                    'phone' => $lead?->phone,
                    'wa_phone' => $phoneDigits,
                    'email' => $lead?->email,
                    'notes' => $lfu->notes,
                    'next_action' => null,
                    'scheduled_date' => $fuDate,
                    'scheduled_label' => Carbon::parse($fuDate)->format('d M Y'),
                    'sort_key' => $fuDate . ' 09:00:00',
                    'admin_name' => $lfu->admin?->name ?? 'Admin',
                    'target_url' => $lead ? route('admin.leads.show', $lead->id) : '#',
                    'bucket' => $status === 'closed' ? 'closed' : ($fuDate < $today ? 'overdue' : ($fuDate === $today ? 'today' : 'upcoming')),
                ]);
            }
        }

        $items = $filter === 'closed'
            ? $items->sortByDesc('sort_key')->values()
            : $items->sortBy('sort_key')->values();

        return view('admin.follow_ups.index', [
            'items' => $items,
            'stats' => $stats,
            'filter' => $filter,
            'customDate' => $customDate,
            'type' => $type,
            'search' => $search,
            'today' => $today,
        ]);
    }

    public function close(string $type, int $id)
    {
        if ($type === 'candidate') {
            $fu = CrmFollowUp::findOrFail($id);
            $fu->update(['status' => 'closed']);
        } elseif ($type === 'lead') {
            $fu = LeadFollowUp::with('lead')->findOrFail($id);
            if ($fu->lead) {
                $fu->lead->update(['status' => 'closed']);
            }
        } else {
            abort(404);
        }

        return back()->with('success', 'Follow-up marked as done / closed.');
    }

    public function reschedule(Request $request, string $type, int $id)
    {
        $validated = $request->validate([
            'follow_up_date' => 'required|date',
        ]);

        if ($type === 'candidate') {
            $fu = CrmFollowUp::findOrFail($id);
            $payload = [
                'follow_up_date' => $validated['follow_up_date'],
                'status' => 'open',
            ];
            if (Schema::hasColumn('crm_follow_ups', 'follow_up_at')) {
                $payload['follow_up_at'] = Carbon::parse($validated['follow_up_date'], 'Asia/Kolkata')->setTime(10, 0)->setTimezone(config('app.timezone'));
                $payload['reminder_sent_at'] = null;
            }
            $fu->update($payload);
        } elseif ($type === 'lead') {
            $fu = LeadFollowUp::with('lead')->findOrFail($id);
            $fu->update([
                'follow_up_date' => $validated['follow_up_date'],
            ]);
            if ($fu->lead && $fu->lead->status === 'closed') {
                $fu->lead->update(['status' => 'contacted']);
            }
        } else {
            abort(404);
        }

        return back()->with('success', 'Follow-up rescheduled to ' . Carbon::parse($validated['follow_up_date'])->format('d M Y') . '.');
    }

    private function matchesFilter(string $status, string $fuDate, string $today, string $filter, string $customDate): bool
    {
        if ($filter === 'closed') {
            return $status === 'closed';
        }

        if ($status === 'closed') {
            return false;
        }

        return match ($filter) {
            'today' => $fuDate === $today,
            'overdue' => $fuDate < $today,
            'upcoming' => $fuDate > $today,
            'date' => $fuDate === $customDate,
            default => true,
        };
    }

    private function matchesSearch(string $haystack, string $rawPhone, string $search): bool
    {
        $needle = mb_strtolower($search, 'UTF-8');
        if (str_contains($haystack, $needle)) {
            return true;
        }

        $digits = AdminSearchHelper::phoneDigits($search);
        if ($digits !== null) {
            $phoneOnly = preg_replace('/\D+/', '', $rawPhone) ?? '';
            return str_contains($phoneOnly, $digits);
        }

        return false;
    }
}
