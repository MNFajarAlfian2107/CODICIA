<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PasswordOtpMail extends Mailable
{
    public function __construct(public string $name, public string $otp, public int $minutes = 5)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Kode OTP Reset Kata Sandi — CODICIA');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.otp', text: 'emails.otp-text');
    }
}
