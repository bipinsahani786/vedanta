<?php

namespace App\Mail;

use App\Support\EmailDeliverability;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AgreementLinkMail extends Mailable
{
    use Queueable, SerializesModels;

    public $candidate;
    public $signUrl;

    /**
     * Create a new message instance.
     */
    public function __construct($candidate, $signUrl)
    {
        $this->candidate = $candidate;
        $this->signUrl = $signUrl;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $replyTo = EmailDeliverability::replyToAddress();

        return new Envelope(
            subject: 'Complete Your Registration Agreement - ' . config('app.name'),
            replyTo: $replyTo ? [$replyTo] : [],
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'emails.agreement_link',
            text: 'emails.agreement_link_text',
            with: [
                'candidate' => $this->candidate,
                'signUrl' => $this->signUrl,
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
