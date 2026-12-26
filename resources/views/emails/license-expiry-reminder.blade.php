@extends('emails.layout')

@section('content')
    <p>مرحباً {{ $nursery->owner->name }}،</p>
    <p>
        ترخيص حضانة <strong>{{ $nursery->name }}</strong>
        بينتهي بعد <strong>{{ $days }}</strong> يوم،
        بتاريخ <span dir="ltr">{{ $nursery->license_expiry->format('Y-m-d') }}</span>.
    </p>
    @if ($nursery->license_number)
    <p>رقم الترخيص: <span dir="ltr">{{ $nursery->license_number }}</span></p>
    @endif
    <p>يرجى تجديد الترخيص قبل هذا التاريخ.</p>
@endsection
