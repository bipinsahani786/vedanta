<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\KrayaWhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendBulkWhatsAppJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    /**
     * @param array<int, int> $userIds
     * @param array<int, string> $rawParams
     */
    public function __construct(
        public array $userIds,
        public string $mode,
        public ?string $templateName = null,
        public array $rawParams = [],
        public ?string $sessionMessage = null,
        public ?int $sentBy = null,
        public string $eventKey = 'bulk_whatsapp'
    ) {
    }

    public function handle(KrayaWhatsAppService $whatsapp): void
    {
        if (! $whatsapp->isMasterEnabled()) {
            return;
        }

        User::whereIn('id', $this->userIds)
            ->select(['id', 'name', 'email', 'phone', 'candidate_uid', 'role'])
            ->chunkById(50, function ($users) use ($whatsapp) {
                foreach ($users as $user) {
                    if (empty($user->phone)) {
                        continue;
                    }

                    if ($this->mode === 'session' && ! empty($this->sessionMessage)) {
                        $body = str_replace(
                            ['{name}', '{first_name}', '{email}', '{phone}', '{candidate_id}'],
                            [
                                trim((string) $user->name) ?: 'User',
                                $whatsapp->firstName($user->name, 'there'),
                                (string) $user->email,
                                (string) $user->phone,
                                (string) ($user->candidate_uid ?? ''),
                            ],
                            $this->sessionMessage
                        );

                        $whatsapp->sendSessionMessage(
                            to: $user->phone,
                            message: $body,
                            type: 'text',
                            context: [
                                'user_id' => $user->id,
                                'sent_by' => $this->sentBy,
                                'recipient_name' => $user->name,
                                'event_key' => $this->eventKey,
                            ]
                        );
                    } elseif (! empty($this->templateName)) {
                        $params = ! empty($this->rawParams)
                            ? $whatsapp->resolveUserParams($user, $this->rawParams)
                            : [$whatsapp->firstName($user->name, 'there')];

                        $fitted = $whatsapp->fitParamsForTemplate($this->templateName, $params, $user->name);

                        $whatsapp->sendTemplateMessage(
                            to: $user->phone,
                            templateName: $this->templateName,
                            params: $fitted,
                            leadName: $user->name,
                            context: [
                                'user_id' => $user->id,
                                'sent_by' => $this->sentBy,
                                'event_key' => $this->eventKey,
                            ]
                        );
                    }
                }
            });
    }
}
