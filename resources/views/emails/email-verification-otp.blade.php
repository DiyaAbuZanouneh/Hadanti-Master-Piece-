@extends('emails.layout')

@section('content')
    <p>رمز تأكيد بريدك الإلكتروني في حضانتي:</p>
    <h2 style="margin: 16px 0; padding: 14px; background: #fff3ec; border-radius: 12px; text-align: center; font-size: 30px; letter-spacing: 8px; color: #d4592f" dir="ltr">{{ $code }}</h2>
    <p>الرمز صالح لمدة {{ $minutes }} دقائق. إذا ما أنشأت حساباً، تجاهل هذه الرسالة.</p>
@endsection
