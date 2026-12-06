<?php

namespace App\Mail;

use App\Models\Nursery;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;


class NurseryStatusChanged extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;
    public int $tries = 3;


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