@extends('emails.layout', ['greetingName' => $nursery->owner->name])

@section('heading', __('emails.license.heading'))

@section('content')
    <p>{{ __('emails.license.intro') }}</p>
    <div style="margin: 20px 0; padding: 14px 16px; background: #fff3ec; border-radius: 12px">
        <div>{{ __('emails.license.nursery') }} <strong>{{ $nursery->name }}</strong></div>
        @if ($nursery->license_number)
        <div>{{ __('emails.license.number') }} <span dir="ltr">{{ $nursery->license_number }}</span></div>
        @endif
        <div>{{ __('emails.license.expiry') }} <strong dir="ltr">{{ $nursery->license_expiry->format('Y-m-d') }}</strong></div>
        <div>{{ __('emails.license.left') }} <strong>{{ $days }}</strong></div>
    </div>
    <p>{{ __('emails.license.renew') }}</p>
@endsection
