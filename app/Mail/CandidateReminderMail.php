<?php

namespace App\Mail;

use App\Models\User;
use App\Support\EmailDeliverability;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class CandidateReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $user;
    public $reason;
    public $actionUrl;
    public ?string $unsubscribeUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(User $user, string $reason, string $actionUrl, ?string $unsubscribeUrl = null)
    {
        $this->user = $user;
        $this->reason = $reason;
        $this->actionUrl = $actionUrl;
        $this->unsubscribeUrl = $unsubscribeUrl;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $replyTo = EmailDeliverability::replyToAddress();

        return new Envelope(
            subject: 'Action Required: ' . $this->reason . ' - Vedanta',
            replyTo: $replyTo ? [$replyTo] : [],
        );
    }

    public function headers(): Headers
    {
        return EmailDeliverability::buildHeaders($this->unsubscribeUrl);
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.candidate.onboarding_reminder',
            text: 'emails.candidate.onboarding_reminder_text',
            with: [
                'user' => $this->user,
                'reason' => $this->reason,
                'actionUrl' => $this->actionUrl,
                'unsubscribeUrl' => $this->unsubscribeUrl,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
