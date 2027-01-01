@extends('emails.layout', ['greetingName' => $ticket->user->name])

@section('heading', __($decision ? 'emails.ticket.decision_heading' : 'emails.ticket.update_heading'))

@section('content')
    @if ($decision === 'approved')
    <p>{{ __('emails.ticket.approved', ['id' => $ticket->id]) }}</p>
    @if ($refund > 0)
    <p><strong>{{ __('emails.ticket.refund', ['amount' => number_format($refund, 3)]) }}</strong></p>
    @else
    <p>{{ __('emails.ticket.no_refund') }}</p>
    @endif
    @elseif ($decision === 'rejected')
    <p>{{ __('emails.ticket.rejected', ['id' => $ticket->id]) }}</p>
    @else
    <p>{{ __('emails.ticket.updated', ['id' => $ticket->id, 'status' => __('emails.ticket.status.' . $ticket->status)]) }}</p>
    @endif

    <div style="margin: 20px 0; padding: 14px 16px; background: #fbf9f3; border-radius: 12px; white-space: pre-line">{{ __('emails.ticket.text') }} {{ \Illuminate\Support\Str::limit($ticket->description, 200) }}</div>

    @if ($ticket->admin_note)
    <div style="margin: 20px 0; padding: 14px 16px; background: #fff3ec; border-radius: 12px; white-space: pre-line">{{ __('emails.ticket.reply') }} {{ $ticket->admin_note }}</div>
    @endif
@endsection
