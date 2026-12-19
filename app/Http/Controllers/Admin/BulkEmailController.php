<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use App\Models\User;
use App\Jobs\SendBulkTemplateEmail;
use Illuminate\Http\Request;

class BulkEmailController extends Controller
{
    public function index()
    {
        $templates = EmailTemplate::all();
        return view('admin.bulk_email.index', compact('templates'));
    }

    public function searchUsers(Request $request)
    {
        $query = User::query();

        if ($request->filled('role')) {
            if ($request->role === 'candidate') {
                $query->where('role', 'candidate');
            } elseif ($request->role === 'employer') {
                $query->where('role', 'employer');
            }
        } else {
            $query->whereIn('role', ['candidate', 'employer']);
        }

        if ($request->filled('stage')) {
            $stage = trim((string) $request->stage);
            $query->where('role', 'candidate');
            match ($stage) {
                'completed' => $query->whereHas('profile', fn ($q) => $q->registrationCompleted()),
                'signed' => $query->whereHas('profile', fn ($q) => $q->where('is_fee_paid', false)->where('is_agreement_signed', true)),
                'pending_agreement' => $query->whereDoesntHave('profile', fn ($q) => $q->withSignedAgreement()),
                'pending_fee' => $query->whereDoesntHave('profile', fn ($q) => $q->withPaidPlan()),
                'pending_profile' => $query->whereDoesntHave('profile', fn ($q) => $q->withCompletedDetails()),
                'active_paid' => $query->whereHas('profile', fn ($q) => $q->where('is_fee_paid', true)),
                'pending_service_charge_dues' => $query->withPendingServiceChargeDues(),
                default => null,
            };
        }

        if ($request->filled('search')) {
            $search = \App\Support\AdminSearchHelper::term($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('profile', fn ($pq) => $pq->where('vpa_id', 'like', "%{$search}%"))
                    ->orWhereHas('employerProfile', fn ($ep) => $ep->where('school_name', 'like', "%{$search}%"));
                \App\Support\AdminSearchHelper::orWherePhoneLike($q, 'phone', $search);
                if ($numId = \App\Support\AdminSearchHelper::extractNumericId($search)) {
                    $q->orWhere('users.id', $numId);
                }
            });
        }

        $users = $query->paginate(20, ['id', 'name', 'email', 'role']);
        return response()->json($users);
    }

    public function send(Request $request)
    {
        $request->validate([
            'template_id' => 'required|exists:email_templates,id',
            'user_ids' => 'required|array',
            'user_ids.*' => 'exists:users,id',
            'subject' => 'required|string',
            'body' => 'required|string',
        ]);

        $userIds = $request->user_ids;
        $subject = $request->subject;
        $body = $request->body;

        // Process in chunks or queue
        SendBulkTemplateEmail::dispatch($userIds, $subject, $body);

        return redirect()->back()->with('success', 'Bulk email has been queued and will be sent shortly.');
    }
}
