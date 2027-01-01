@extends('emails.layout', ['greetingName' => $name])

@section('heading', __('emails.verify.heading'))

@section('content')
    <p>{{ __('emails.verify.intro') }}</p>
    @include('emails.code')
    <p style="color: #777777">{{ __('emails.verify.ignore') }}</p>
@endsection
