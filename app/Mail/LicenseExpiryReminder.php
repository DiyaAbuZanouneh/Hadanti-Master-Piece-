<?php

namespace App\Mail;

use App\Models\Nursery;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LicenseExpiryReminder extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Nursery $nursery, public int $days)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(from: new Address(config('mail.from.address'), __('emails.brand')), subject: __('emails.license.subject'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.license-expiry-reminder');
    }
}