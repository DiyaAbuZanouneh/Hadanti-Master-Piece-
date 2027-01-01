<?php

namespace App\Mail;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;


class TicketReplied extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;
    public int $tries = 3;


    public function __construct(
        public Ticket $ticket,
        public ?string $decision = null,
        public float $refund = 0
    ) {
    }

    public function envelope(): Envelope
    {
        $key = $this->decision ? 'emails.ticket.decision_subject' : 'emails.ticket.update_subject';

        return new Envelope(from: new Address(config('mail.from.address'), __('emails.brand')), subject: __($key, ['id' => $this->ticket->id]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.ticket-replied');
    }
}