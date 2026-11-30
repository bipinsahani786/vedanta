<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ImportedUserResetPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;

    public string $resetUrl;

    public int $expiresInMinutes;

    public function __construct(User $user, string $resetUrl, int $expiresInMinutes = 60)
    {
        $this->user = $user;
        $this->resetUrl = $resetUrl;
        $this->expiresInMinutes = $expiresInMinutes;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welcome to Vedanta Placement Agency® — Set / Reset Your Password',
        );
    }

    public function content(): Content
    {
        $roleLabel = $this->user->role === 'employer' ? 'School / Employer Portal' : 'Candidate Portal';

        return new Content(
            markdown: 'emails.imported_user_reset_password',
            with: [
                'user' => $this->user,
                'roleLabel' => $roleLabel,
                'resetUrl' => $this->resetUrl,
                'loginUrl' => route('login'),
                'forgotPasswordUrl' => route('password.request'),
                'expiresInMinutes' => $this->expiresInMinutes,
            ],
        );
    }
}
