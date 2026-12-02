<?php

namespace App\Mail;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ApplicationStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $application;

    /**
     * Create a new message instance.
     */
    public function __construct(JobApplication $application)
    {
        $this->application = $application;
    }

    public function envelope(): Envelope
    {
        $subject = 'Update on Your Application: ' . $this->application->jobPost->title;
        
        if ($this->application->status === 'hired') {
            $subject = 'Congratulations! You are Hired: ' . $this->application->jobPost->title;
        } elseif ($this->application->status === 'interviewed') {
            $subject = 'Shortlisted (Scheduled Interview): ' . $this->application->jobPost->title;
        } elseif ($this->application->status === 'shortlisted') {
            $subject = 'Application Forwarded to School: ' . $this->application->jobPost->title;
        } elseif ($this->application->status === 'rejected') {
            $subject = 'Application Status Update: ' . $this->application->jobPost->title;
        } elseif ($this->application->status === 'hold') {
            $subject = 'Application Placed On Hold: ' . $this->application->jobPost->title;
        }

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'emails.candidate.application_status',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
