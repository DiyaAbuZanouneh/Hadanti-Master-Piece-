{{-- The one-time code, large enough to read and copy --}}
<div style="margin: 20px 0; padding: 16px; background: #fff3ec; border-radius: 12px; text-align: center; font-size: 30px; font-weight: bold; letter-spacing: 8px; color: #d4592f" dir="ltr">{{ $code }}</div>
<p>{{ __('emails.code_valid', ['minutes' => $minutes]) }}</p>
