<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendBulkWhatsAppJob;
use App\Models\User;
use App\Services\KrayaWhatsAppService;
use Illuminate\Http\Request;

class BulkWhatsAppController extends Controller
{
    public function index(KrayaWhatsAppService $whatsapp)
    {
        $masterEnabled = $whatsapp->isMasterEnabled();
        $templates = $whatsapp->listTemplates(false);

        $phoneScope = fn ($q) => $q->whereNotNull('phone')->where('phone', '!=', '');

        $counts = [
            'all' => $phoneScope(User::query())->count(),
            'candidate' => $phoneScope(User::where('role', 'candidate'))->count(),
            'employer' => $phoneScope(User::where('role', 'employer'))->count(),
            'subadmin' => $phoneScope(User::where('role', 'subadmin'))->count(),
        ];

        return view('admin.bulk_whatsapp.index', compact('masterEnabled', 'templates', 'counts'));
    }

    public function searchUsers(Request $request)
    {
        $query = trim((string) $request->input('q', ''));
        $role = trim((string) $request->input('role', 'all'));

        $users = User::query()
            ->select(['id', 'name', 'email', 'phone', 'role'])
            ->whereNotNull('phone')
            ->where('phone', '!=', '');

        if ($role !== 'all') {
            $users->where('role', $role);
        }

        if ($query !== '') {
            $users->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('email', 'like', "%{$query}%")
                    ->orWhereHas('profile', fn ($pq) => $pq->where('vpa_id', 'like', "%{$query}%"))
                    ->orWhereHas('employerProfile', fn ($ep) => $ep->where('school_name', 'like', "%{$query}%"));
                \App\Support\AdminSearchHelper::orWherePhoneLike($q, 'phone', $query);
                if ($numId = \App\Support\AdminSearchHelper::extractNumericId($query)) {
                    $q->orWhere('users.id', $numId);
                }
            });
        }

        $results = $users->latest()->limit(150)->get();

        return response()->json($results);
    }

    public function send(Request $request, KrayaWhatsAppService $whatsapp)
    {
        $request->validate([
            'send_mode' => 'required|in:template,session',
            'template_name' => 'nullable|required_if:send_mode,template|string|max:120',
            'params' => 'nullable|array',
            'session_message' => 'nullable|required_if:send_mode,session|string|max:2000',
            'target_type' => 'required|in:selected,all,candidate,employer',
            'user_ids' => 'nullable|array',
            'user_ids.*' => 'integer|exists:users,id',
        ]);

        if (! $whatsapp->isMasterEnabled()) {
            return back()->with('error', 'Global WhatsApp API switch is currently OFF. Enable it in WhatsApp API & Logs Settings first.');
        }

        $query = User::query()
            ->whereNotNull('phone')
            ->where('phone', '!=', '');

        if ($request->target_type === 'selected') {
            $ids = array_values(array_unique(array_map('intval', (array) $request->input('user_ids', []))));
            if (empty($ids)) {
                return back()->with('error', 'Please select at least one user with a phone number.');
            }
            $query->whereIn('id', $ids);
        } elseif ($request->target_type === 'candidate') {
            $query->where('role', 'candidate');
        } elseif ($request->target_type === 'employer') {
            $query->where('role', 'employer');
        }

        $totalMatched = (clone $query)->count();
        if ($totalMatched === 0) {
            return back()->with('warning', 'No recipients with a valid phone number were found for this target.');
        }

        $rawParams = array_values(array_map(static fn ($v) => trim((string) $v), (array) $request->input('params', [])));
        $dispatchedChunks = 0;
        $sentBy = auth()->id();

        $query->select('id')->orderBy('id')->chunkById(50, function ($rows) use ($request, $rawParams, $sentBy, &$dispatchedChunks) {
            $ids = $rows->pluck('id')->all();
            if (! empty($ids)) {
                SendBulkWhatsAppJob::dispatch(
                    userIds: $ids,
                    mode: (string) $request->send_mode,
                    templateName: $request->template_name,
                    rawParams: $rawParams,
                    sessionMessage: $request->session_message,
                    sentBy: $sentBy,
                    eventKey: 'bulk_whatsapp_page'
                );
                $dispatchedChunks++;
            }
        });

        return back()->with('success', "Bulk WhatsApp queued for {$totalMatched} recipient(s) across {$dispatchedChunks} background batch(es).");
    }
}
