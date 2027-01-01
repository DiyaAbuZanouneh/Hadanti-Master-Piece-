@extends('emails.layout', ['greetingName' => $nursery->owner->name])

@section('heading', __("emails.nursery.$event.heading"))

@section('content')
    {{-- the name is escaped here, because the sentence is printed unescaped to keep it bold --}}
    <p>{!! __("emails.nursery.$event.body", ['name' => '<strong>' . e($nursery->name) . '</strong>']) !!}</p>

    @if ($event === 'rejected')
    <div style="margin: 20px 0; padding: 14px 16px; background: #fff3ec; border-radius: 12px; white-space: pre-line">{{ __('emails.nursery.reason') }} {{ $nursery->reject_reason }}</div>
    @endif
@endsection
