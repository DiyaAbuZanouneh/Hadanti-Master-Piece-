<?php

namespace App\Mail;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketReplied extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public Ticket $ticket,
        public ?string $decision = null,
        public float $refund = 0
    ) {
    }

    public function envelope(): Envelope
    {
        $subject = $this->decision ? 'قرار طلب الإلغاء' : 'تحديث على تذكرتك';

        return new Envelope(subject: "Hadanti - {$subject} #{$this->ticket->id}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.ticket-replied');
    }
}