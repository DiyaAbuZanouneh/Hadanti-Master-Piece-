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
                'parents',
                'كيف أحجز مكاناً لطفلي؟',
                'How do I book a place for my child?',
                'أنشئ حساب ولي أمر، أضف طفلك، ابحث عن حضانة تناسب عمره وموقع عملك، ثم أرسل طلب حجز. بعد قبول الحضانة تدفع أونلاين.',
                'Create a parent account, add your child, search for a nursery that fits their age and your workplace, then send a booking request. Once the nursery accepts, you pay online.',
            ],
            [
                'parents',
                'هل جميع الحضانات مرخّصة؟',
                'Are all nurseries licensed?',
                'نعم. تراجع الإدارة الرخصة والسجل التجاري قبل ظهور أي حضانة في البحث، وتتوقف الحضانة تلقائياً عند انتهاء الرخصة.',
                'Yes. The admin reviews the license and commercial register before any nursery appears in search, and a nursery is paused automatically when its license expires.',
            ],
            [
                'payment',
                'كيف أدفع؟',
                'How do I pay?',
                'الدفع أونلاين بالدينار الأردني (JOD) بالبطاقة، وبعد قبول الحجز فقط.',
                'Payment is online in Jordanian dinar (JOD) by card, and only after the booking is accepted.',
            ],
            [
                'payment',
                'ماذا لو احتجت لإلغاء الحجز؟',
                'What if I need to cancel a booking?',
                'يمكنك إرسال طلب إلغاء، ويُحسب الاسترداد حسب سياسة الإلغاء المنشورة في صفحة الأسعار.',
                'You can send a cancellation request, and the refund is worked out by the cancellation policy shown on the pricing page.',
            ],
            [
                'parents',
                'ماذا أتابع عن طفلي كل يوم؟',
                'What can I follow about my child each day?',
                'تصلك كل يوم تقارير الصف وما يخص طفلك تحديداً من حضور وأنشطة وملاحظات، وتنبيهات فورية عند وجود حالة صحية.',
                'Every day you receive the class report and what concerns your child specifically: attendance, activities and notes, plus instant alerts for any health case.',
            ],
            [
                'nurseries',
                'كيف أسجّل حضانتي في المنصة؟',
                'How do I register my nursery?',
                'أنشئ حساب صاحب حضانة وأرسل بيانات الحضانة مع الرخصة والسجل التجاري. بعد موافقة الإدارة تظهر حضانتك للأهالي.',
                'Create an owner account and submit your nursery details with the license and commercial register. Once the admin approves, your nursery is visible to parents.',
            ],
            [
                'parents',
                'كيف ألاقي حضانة قريبة من شغلي؟',
                'How do I find a nursery near my work?',
                'حدّد موقع عملك على الخريطة من حسابك، وبتترتب الحضانات من الأقرب للأبعد.',
                'Set your workplace on the map in your account, and nurseries are listed from the nearest to the farthest.',
            ],
            [
                'parents',
                'هل بقدر أقيّم الحضانة؟',
                'Can I rate a nursery?',
                'نعم، بعد ما يكتمل الحجز بتعطيها من نجمة لخمس نجوم مع تعليق إذا حابب، وصاحب الحضانة بيقدر يرد.',
                'Yes, once a booking is completed you give it one to five stars with an optional comment, and the owner can reply.',
            ],
            [
                'parents',
                'هل بقدر أعدّل تقييمي؟',
                'Can I edit my review?',
                'نعم، بتقدر تعدّل تقييمك أو تحذفه من حسابك.',
                'Yes, you can edit or delete your review from your account.',
            ],
            [
                'payment',
                'متى بدفع؟',
                'When do I pay?',
                'بعد ما تقبل الحضانة طلبك. إلك مهلة محددة للدفع قبل أول يوم، وإذا ما دفعت خلالها بينتهي الطلب.',
                'After the nursery accepts your request. You have a set time to pay before the first day, and the request expires if you do not.',
            ],
            [
                'payment',
                'كم بسترد إذا ألغيت؟',
                'How much do I get back if I cancel?',
                'بيعتمد على وقت الإلغاء: استرداد كامل إذا ألغيت بدري، وجزئي إذا قرّب موعد البدء. النسب والمدة مكتوبة بصفحة الأسعار.',
                'It depends on when you cancel: a full refund if you cancel early, and a partial one close to the start. The figures are on the pricing page.',
            ],
            [
                'payment',
                'إذا بلّش الاشتراك الشهري، بقدر ألغيه؟',
                'Can I cancel a monthly subscription that already started?',
                'نعم، وبتسترد جزء من قيمة الأيام المتبقية حسب سياسة الإلغاء.',
                'Yes, and you get back part of the value of the unused days, by the cancellation policy.',
            ],
            [
                'payment',
                'شو الفرق بين الحجز اليومي والشهري؟',
                'What is the difference between daily and monthly booking?',
                'اليومي لأيام محددة بتختارها، والشهري اشتراك لشهر كامل. كل حضانة بتحدد سعر كل واحد.',
                'Daily is for the days you choose, and monthly is a subscription for a whole month. Each nursery sets both prices.',
            ],
            [
                'nurseries',
                'متى بتظهر حضانتي للأهالي؟',
                'When does my nursery appear to parents?',
                'بعد ما تراجع الإدارة الرخصة والسجل التجاري وتوافق على طلبك.',
                'After the admin reviews the license and commercial register and approves your request.',
            ],
            [
                'nurseries',
                'كيف بتعامل مع طلبات الحجز؟',
                'How do I handle booking requests?',
                'بتوصلك الطلبات بحسابك، وبتقبل أو بترفض كل طلب، وبتتابع الأماكن المتاحة بكل فصل.',
                'Requests arrive in your account, you accept or reject each one, and you follow the free places in every class.',
            ],
            [
                'nurseries',
                'هل في عمولة على الحجوزات؟',
                'Is there a commission on bookings?',
                'نعم، المنصة بتاخد نسبة من المدفوعات، وبتظهر النسبة بصفحة «للحضانات» وبحسابك.',
                'Yes, the platform takes a share of the payments, and the rate is shown on the for-nurseries page and in your account.',
            ],
            [
                'nurseries',
                'شو بصير لما تنتهي الرخصة؟',
                'What happens when my license expires?',
                'بتتوقف حضانتك عن الظهور بالبحث لحد ما تجدد الرخصة وتوافق عليها الإدارة.',
                'Your nursery stops appearing in search until you renew the license and the admin approves it.',
            ],
            [
                'nurseries',
                'هل بقدر أضيف معلمين؟',
                'Can I add teachers?',
                'نعم، بتضيف معلميك من حسابك، وبتوزعهم على الفصول، وبتتابع تقارير الصف اليومية.',
                'Yes, you add your teachers from your account, assign them to classes and follow the daily class reports.',
            ],
        ];

        foreach ($faqs as $index => [$category, $questionAr, $questionEn, $answerAr, $answerEn]) {
            Faq::updateOrCreate(
                ['question_en' => $questionEn],
                [
                    'category'    => $category,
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
