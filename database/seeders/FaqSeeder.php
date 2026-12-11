<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            [
                'كيف أحجز مكاناً لطفلي؟',
                'How do I book a place for my child?',
                'أنشئ حساب ولي أمر، أضف طفلك، ابحث عن حضانة تناسب عمره وموقع عملك، ثم أرسل طلب حجز. بعد قبول الحضانة تدفع أونلاين.',
                'Create a parent account, add your child, search for a nursery that fits their age and your workplace, then send a booking request. Once the nursery accepts, you pay online.',
            ],
            [
                'هل جميع الحضانات مرخّصة؟',
                'Are all nurseries licensed?',
                'نعم. تراجع الإدارة الرخصة والسجل التجاري قبل ظهور أي حضانة في البحث، وتتوقف الحضانة تلقائياً عند انتهاء الرخصة.',
                'Yes. The admin reviews the license and commercial register before any nursery appears in search, and a nursery is paused automatically when its license expires.',
            ],
            [
                'كيف أدفع؟',
                'How do I pay?',
                'الدفع أونلاين بالدينار الأردني (JOD) بالبطاقة، وبعد قبول الحجز فقط.',
                'Payment is online in Jordanian dinar (JOD) by card, and only after the booking is accepted.',
            ],
            [
                'ماذا لو احتجت لإلغاء الحجز؟',
                'What if I need to cancel a booking?',
                'يمكنك إرسال طلب إلغاء، ويُحسب الاسترداد حسب سياسة الإلغاء المنشورة في صفحة الأسعار.',
                'You can send a cancellation request, and the refund is worked out by the cancellation policy shown on the pricing page.',
            ],
            [
                'ماذا أتابع عن طفلي كل يوم؟',
                'What can I follow about my child each day?',
                'تصلك كل يوم تقارير الصف وما يخص طفلك تحديداً من حضور وأنشطة وملاحظات، وتنبيهات فورية عند وجود حالة صحية.',
                'Every day you receive the class report and what concerns your child specifically: attendance, activities and notes, plus instant alerts for any health case.',
            ],
            [
                'كيف أسجّل حضانتي في المنصة؟',
                'How do I register my nursery?',
                'أنشئ حساب صاحب حضانة وأرسل بيانات الحضانة مع الرخصة والسجل التجاري. بعد موافقة الإدارة تظهر حضانتك للأهالي.',
                'Create an owner account and submit your nursery details with the license and commercial register. Once the admin approves, your nursery is visible to parents.',
            ],
        ];

        foreach ($faqs as $index => [$questionAr, $questionEn, $answerAr, $answerEn]) {
            Faq::updateOrCreate(
                ['question_en' => $questionEn],
                [
                    'question_ar' => $questionAr,
                    'answer_ar'   => $answerAr,
                    'answer_en'   => $answerEn,
                    'sort_order'  => $index + 1,
                    'is_active'   => true,
                ]
            );
        }
    }
}
