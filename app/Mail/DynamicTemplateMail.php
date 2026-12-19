<?php

namespace App\Mail;

use App\Services\EmailHtmlNormalizer;
use App\Support\EmailDeliverability;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class DynamicTemplateMail extends Mailable
{
    use Queueable, SerializesModels;

    public $subjectLine;
    public $bodyContent;
    public ?string $unsubscribeUrl;

    public function __construct($subjectLine, $bodyContent, ?string $unsubscribeUrl = null)
    {
        $this->subjectLine = $subjectLine;
        $this->unsubscribeUrl = $unsubscribeUrl;
        $normalized = EmailHtmlNormalizer::forDelivery($bodyContent);
        $this->bodyContent = EmailDeliverability::appendUnsubscribeFooterHtml($normalized, $unsubscribeUrl);
    }

    public function envelope(): Envelope
    {
        $replyTo = EmailDeliverability::replyToAddress();

        return new Envelope(
            subject: $this->subjectLine,
            replyTo: $replyTo ? [$replyTo] : [],
        );
    }

    public function headers(): Headers
    {
        return EmailDeliverability::buildHeaders($this->unsubscribeUrl);
    }

    public function content(): Content
    {
        return new Content(
            htmlString: $this->bodyContent,
            text: 'emails.plain_text',
            with: [
                'plainBody' => EmailDeliverability::htmlToPlainText($this->bodyContent, $this->unsubscribeUrl),
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
