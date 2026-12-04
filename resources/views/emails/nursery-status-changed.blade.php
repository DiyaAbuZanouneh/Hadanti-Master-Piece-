<div dir="rtl" style="font-family: Tahoma, Arial, sans-serif">
    <p>مرحباً {{ $nursery->owner->name }}،</p>

    @if ($event === 'approved')
    <p>تم قبول حضانة <strong>{{ $nursery->name }}</strong> على منصة Hadanti.</p>
    @elseif ($event === 'rejected')
    <p>نأسف، تم رفض طلب حضانة <strong>{{ $nursery->name }}</strong>.</p>
    <p style="white-space: pre-line">السبب: {{ $nursery->reject_reason }}</p>
    @elseif ($event === 'suspended')
    <p>تم إيقاف حضانة <strong>{{ $nursery->name }}</strong> مؤقتاً. للاستفسار تواصل مع إدارة المنصة.</p>
    @else
    <p>تمت إعادة تفعيل حضانة <strong>{{ $nursery->name }}</strong>.</p>
    @endif
</div>