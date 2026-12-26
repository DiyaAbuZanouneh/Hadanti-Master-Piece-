{{-- The shared frame of every email: logo, name, slogan. Inline styles, because mail apps ignore stylesheets --}}
<div dir="rtl" style="background: #fbf9f3; padding: 24px 12px; font-family: Tahoma, Arial, sans-serif; color: #343434; line-height: 1.8">
    <div style="max-width: 520px; margin: 0 auto; background: #ffffff; border: 1px solid #ede6d6; border-radius: 16px; overflow: hidden">
        <div style="background: #ec774b; padding: 20px; text-align: center; color: #ffffff">
            {{-- embedded in the message itself, so it shows even while the site has no public address --}}
            <img src="{{ $message->embed(public_path('images/logo-icon.png')) }}" alt="" width="64" height="64" style="background: #ffffff; border-radius: 16px; padding: 6px">
            <div style="font-size: 22px; font-weight: bold">حضانتي</div>
            <div style="font-size: 13px">طفلك بأيدٍ أمينة</div>
        </div>
        <div style="padding: 24px">
            @yield('content')
        </div>
        <div style="padding: 14px; border-top: 1px solid #ede6d6; text-align: center; font-size: 12px; color: #777777">
            منصة حضانتي - Hadanti
        </div>
    </div>
</div>
