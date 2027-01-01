@extends('emails.layout', ['greetingName' => $name])

@section('heading', __('emails.reset.heading'))

@section('content')
    <p>{{ __('emails.reset.intro') }}</p>
    @include('emails.code')
    <p style="color: #777777">{{ __('emails.reset.ignore') }}</p>
@endsection
