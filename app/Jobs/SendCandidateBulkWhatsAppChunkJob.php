<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\KrayaWhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SendCandidateBulkWhatsAppChunkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    /**
     * @param array<int, int> $candidateIds
     * @param array<int, string> $rawParams
     */
    public function __construct(
        public array $candidateIds,
        public string $batchKey,
        public string $mode,
        public ?string $templateName = null,
        public array $rawParams = [],
        public ?string $sessionMessage = null,
        public bool $smartOnboardingTemplate = false,
        public ?int $sentBy = null
    ) {
    }

    public function handle(KrayaWhatsAppService $whatsapp): void
    {
        if (! $whatsapp->isMasterEnabled()) {
            return;
        }

        $candidates = User::with('profile')
            ->where('role', 'candidate')
            ->whereIn('id', $this->candidateIds)
            ->get()
            ->keyBy('id');

        $sentCount = 0;

        foreach ($this->candidateIds as $candidateId) {
            /** @var User|null $candidate */
            $candidate = $candidates->get($candidateId);
            if (! $candidate || empty($candidate->phone)) {
                continue;
            }

            try {
                if ($this->mode === 'session' && ! empty($this->sessionMessage)) {
                    $body = str_replace(
                        ['{name}', '{first_name}', '{email}', '{phone}', '{candidate_id}'],
                        [
                            trim((string) $candidate->name) ?: 'Candidate',
                            $whatsapp->firstName($candidate->name, 'Candidate'),
                            (string) $candidate->email,
                            (string) $candidate->phone,
                            (string) ($candidate->candidate_uid ?? ''),
                        ],
                        $this->sessionMessage
                    );

                    $res = $whatsapp->sendSessionMessage(
                        to: $candidate->phone,
                        message: $body,
                        type: 'text',
                        context: [
                            'user_id' => $candidate->id,
                            'sent_by' => $this->sentBy,
                            'recipient_name' => $candidate->name,
                            'event_key' => 'crm_bulk_whatsapp',
                        ]
                    );
                } else {
                    $resolvedTemplate = $this->resolveTemplateForCandidate($candidate);
                    $params = ! empty($this->rawParams)
                        ? $whatsapp->resolveUserParams($candidate, $this->rawParams)
                        : [$whatsapp->firstName($candidate->name, 'Candidate')];

                    $fitted = $whatsapp->fitParamsForTemplate($resolvedTemplate, $params, $candidate->name);

                    $res = $whatsapp->sendTemplateMessage(
                        to: $candidate->phone,
                        templateName: $resolvedTemplate,
                        params: $fitted,
                        leadName: $candidate->name,
                        context: [
                            'user_id' => $candidate->id,
                            'sent_by' => $this->sentBy,
                            'event_key' => 'crm_bulk_whatsapp',
                        ]
                    );
                }

                if (! empty($res['success'])) {
                    $sentCount++;
                }
            } catch (\Throwable $e) {
                Log::warning("CRM Bulk WhatsApp failed for candidate {$candidate->id}: " . $e->getMessage());
            }
        }

        $lockKey = "crm_bulk_batch_lock:{$this->batchKey}";
        $stateKey = "crm_bulk_batch:{$this->batchKey}";

        $updateBatchState = function () use ($stateKey, $sentCount) {
            $batch = Cache::get($stateKey);
            if (! is_array($batch)) {
                return;
            }

            $batch['processed'] = (int) ($batch['processed'] ?? 0) + count($this->candidateIds);
            $batch['sent'] = (int) ($batch['sent'] ?? 0) + $sentCount;
            $batch['completed_chunks'] = (int) ($batch['completed_chunks'] ?? 0) + 1;
            $batch['updated_at'] = now()->toDateTimeString();

            if ($batch['completed_chunks'] >= (int) ($batch['total_chunks'] ?? 1)) {
                $batch['status'] = 'completed';
            }

            Cache::put($stateKey, $batch, now()->addHours(12));
        };

        try {
            Cache::lock($lockKey, 10)->block(5, $updateBatchState);
        } catch (\Throwable $e) {
            $updateBatchState();
        }
    }

    protected function resolveTemplateForCandidate(User $candidate): string
    {
        if (! $this->smartOnboardingTemplate) {
            return (string) $this->templateName;
        }

        $reason = strtolower((string) ($candidate->profile?->pending_reason ?? ''));
        if (str_contains($reason, 'profile')) {
            return 'vpa_profile_reminder_1';
        }
        if (str_contains($reason, 'agreement')) {
            return 'vpa_agreement_reminder';
        }
        if (str_contains($reason, 'fee') || str_contains($reason, 'payment') || str_contains($reason, 'plan')) {
            return 'vpa_plan_reminder';
        }

        return ! empty($this->templateName) ? (string) $this->templateName : 'vpa_existing_candidate_checkin';
    }
}
