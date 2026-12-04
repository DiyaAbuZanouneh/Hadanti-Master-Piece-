<?php

namespace App\Mail;

use App\Models\Nursery;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NurseryStatusChanged extends Mailable
{
    use Queueable;
    use SerializesModels;

    private const SUBJECTS = [
        'approved'  => 'تم قبول حضانتك',
        'rejected'  => 'تم رفض طلب الحضانة',
        'suspended' => 'تم إيقاف حضانتك',
        'activated' => 'تمت إعادة تفعيل حضانتك',
    ];

    public function __construct(public Nursery $nursery, public string $event)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Hadanti - ' . self::SUBJECTS[$this->event]);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.nursery-status-changed');
    }
}