<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmailVerificationOtp extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public string $code, public int $minutes, public string $name)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(from: new Address(config('mail.from.address'), __('emails.brand')), subject: __('emails.verify.subject'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.email-verification-otp');
    }
}