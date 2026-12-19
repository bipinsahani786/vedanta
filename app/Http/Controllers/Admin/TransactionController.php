<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = PaymentTransaction::with('candidate');

        if ($search = \App\Support\AdminSearchHelper::term($request->input('search'))) {
            $query->where(function ($sub) use ($search) {
                $sub->where('transaction_id', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%")
                    ->orWhere('gateway_response', 'like', "%{$search}%")
                    ->orWhereHas('candidate', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhereHas('profile', function ($pq) use ($search) {
                                $pq->where('vpa_id', 'like', "%{$search}%")
                                    ->orWhere('agreement_id', 'like', "%{$search}%");
                            });
                        \App\Support\AdminSearchHelper::orWherePhoneLike($q, 'phone', $search);
                    });

                if (is_numeric(ltrim($search, '#'))) {
                    $numVal = (float) ltrim($search, '#');
                    $sub->orWhere('amount', $numVal)
                        ->orWhere('candidate_id', (int) $numVal)
                        ->orWhere('id', (int) $numVal);
                }
            });
        }

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        $baseQuery = clone $query;
        $stats = [
            'total' => (clone $baseQuery)->count(),
            'success' => (clone $baseQuery)->where('status', 'success')->count(),
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'failed' => (clone $baseQuery)->where('status', 'failed')->count(),
        ];

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $transactions = $query->latest()->paginate(20)->withQueryString();

        return view('admin.transactions.index', compact('transactions', 'stats'));
    }

    public function destroy($id)
    {
        $txn = PaymentTransaction::findOrFail($id);
        $candidateId = $txn->candidate_id;
        $wasSuccessReg = ($txn->status === 'success' && $txn->type === 'registration_fee');

        $txn->delete();

        if ($wasSuccessReg && $candidateId) {
            $this->recalculateCandidatePlanFromTransactions((int) $candidateId);
        }

        return back()->with('success', 'Transaction deleted successfully.');
    }

    public function bulkAction(Request $request)
    {
        $request->validate([
            'action' => 'required|in:delete',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $txns = PaymentTransaction::whereIn('id', array_map('intval', $request->ids))->get();
        if ($txns->isEmpty()) {
            return back()->with('warning', 'No transactions found for deletion.');
        }

        $affectedCandidateIds = $txns
            ->where('status', 'success')
            ->where('type', 'registration_fee')
            ->pluck('candidate_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $deletedCount = PaymentTransaction::whereIn('id', $txns->pluck('id')->all())->delete();

        foreach ($affectedCandidateIds as $cid) {
            $this->recalculateCandidatePlanFromTransactions((int) $cid);
        }

        return back()->with('success', "{$deletedCount} transaction(s) deleted cleanly.");
    }

    protected function recalculateCandidatePlanFromTransactions(int $candidateId): void
    {
        $candidate = User::with('profile')->find($candidateId);
        $profile = $candidate?->profile;
        if (! $profile) {
            return;
        }

        $remainingSuccess = PaymentTransaction::where('candidate_id', $candidateId)
            ->where('type', 'registration_fee')
            ->where('status', 'success')
            ->latest()
            ->get();

        $remainingSum = (float) $remainingSuccess->sum('amount');
        $latestTxn = $remainingSuccess->first();

        if ($remainingSuccess->isEmpty()) {
            $profile->update([
                'initial_fee_paid' => false,
                'is_fee_paid' => false,
                'paid_amount' => 0,
                'payment_id' => null,
                'plan_type' => null,
                'total_allowed_applications' => 0,
                'plan_started_at' => null,
                'registration_completed_at' => null,
            ]);
            return;
        }

        $isFullPremium = $remainingSum >= 1000;
        $profile->update([
            'initial_fee_paid' => true,
            'is_fee_paid' => $isFullPremium,
            'plan_type' => $isFullPremium ? 'premium' : 'standard',
            'total_allowed_applications' => $isFullPremium ? 3 : 2,
            'paid_amount' => $remainingSum,
            'payment_id' => $latestTxn?->transaction_id,
            'plan_started_at' => $profile->plan_started_at ?? $latestTxn?->created_at ?? now(),
            'registration_completed_at' => $profile->hasCompletedProfileDetails() ? ($profile->registration_completed_at ?? now()) : null,
        ]);
    }
}
