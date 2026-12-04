<div dir="rtl" style="font-family: Tahoma, Arial, sans-serif">
    <p>مرحباً {{ $ticket->user->name }}،</p>

    @if ($decision === 'approved')
    <p>تمت الموافقة على طلب الإلغاء رقم {{ $ticket->id }}.</p>
    @if ($refund > 0)
    <p>تم تسجيل استرداد بقيمة <strong>{{ number_format($refund, 3) }}</strong> دينار.</p>
    @else
    <p>لا يوجد مبلغ مسترد لهذا الطلب.</p>
    @endif
    @elseif ($decision === 'rejected')
    <p>نأسف، تم رفض طلب الإلغاء رقم {{ $ticket->id }}.</p>
    @else
    <p>
        تم تحديث تذكرتك رقم {{ $ticket->id }}، وحالتها:
        <strong>{{ ['open' => 'مفتوحة', 'in_progress' => 'قيد المعالجة', 'closed' => 'مغلقة'][$ticket->status] }}</strong>
    </p>
    @endif

    <p style="white-space: pre-line">نص التذكرة: {{ \Illuminate\Support\Str::limit($ticket->description, 200) }}</p>

    @if ($ticket->admin_note)
    <p style="white-space: pre-line">رد الإدارة: {{ $ticket->admin_note }}</p>
    @endif
</div>