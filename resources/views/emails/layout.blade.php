{{-- The shared frame of every email. Inline styles, because mail apps ignore stylesheets --}}
@php
    $rtl = app()->getLocale() === 'ar';
    $siteUrl = config('app.url');
    // a button that opens localhost is useless in an inbox, so it waits for a public address
    $isPublic = ! \Illuminate\Support\Str::contains((string) $siteUrl, ['localhost', '127.0.0.1']);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin: 0; padding: 0">
<div dir="{{ $rtl ? 'rtl' : 'ltr' }}" style="background: #fbf9f3; padding: 24px 12px; font-family: Tahoma, Arial, sans-serif; color: #343434; line-height: 1.8; text-align: {{ $rtl ? 'right' : 'left' }}">
    <div style="max-width: 520px; margin: 0 auto; background: #ffffff; border: 1px solid #ede6d6; border-radius: 16px; overflow: hidden">
        {{-- plain text, not a picture, so it shows even when images are blocked --}}
        <div style="background: #ec774b; padding: 24px 20px; text-align: center; color: #ffffff">
            <div style="font-size: 28px; font-weight: bold">{{ __('emails.brand') }}</div>
            <div style="font-size: 13px">{{ __('emails.slogan') }}</div>
        </div>
        <div style="height: 5px; background: #ffd35c"></div>

        <div style="padding: 28px 24px">
            <h1 style="margin: 0 0 16px; font-size: 19px; color: #3f8a63">@yield('heading')</h1>
            <p>{{ __('emails.greeting', ['name' => $greetingName]) }}</p>

            @yield('content')

            @if ($isPublic)
            <p style="text-align: center; margin: 24px 0">
                <a href="{{ $siteUrl }}" style="display: inline-block; padding: 12px 28px; background: #ec774b; color: #ffffff; border-radius: 999px; text-decoration: none; font-weight: bold">{{ __('emails.open') }}</a>
            </p>
            @endif

            <p style="margin: 24px 0 0">{{ __('emails.regards') }}<br><strong>{{ __('emails.team') }}</strong></p>
        </div>

        <div style="padding: 18px; background: #fbf9f3; border-top: 1px solid #ede6d6; text-align: center; font-size: 12px; color: #777777">
            <div>{{ __('emails.contact') }} <a href="https://wa.me/{{ config('ghiras.whatsapp') }}" style="color: #3f8a63">{{ __('emails.whatsapp') }}</a>
                · <a href="{{ config('ghiras.facebook') }}" style="color: #3f8a63">{{ __('emails.facebook') }}</a>
                · <a href="{{ config('ghiras.instagram') }}" style="color: #3f8a63">{{ __('emails.instagram') }}</a></div>
            <div dir="ltr">{{ config('ghiras.phone') }}</div>
            <div style="margin-top: 8px">{{ __('emails.automated') }}</div>
        </div>
    </div>
</div>
</body>
</html>
