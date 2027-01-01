<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\StripeWebhookController;
use App\Http\Controllers\Api\Parents\CancellationPolicyController as ParentCancellationPolicyController;
use App\Http\Controllers\Api\SupportTicketController;
use App\Http\Controllers\Api\Site\NurseryController as SiteNurseryController;
use App\Http\Controllers\Api\Site\PricingController as SitePricingController;
use App\Http\Controllers\Api\Site\StatsController as SiteStatsController;
use App\Http\Controllers\Api\Site\FaqController as SiteFaqController;
use App\Http\Controllers\Api\Site\ContactController as SiteContactController;
use App\Http\Controllers\Api\Site\ReviewController as SiteReviewController;
use App\Http\Controllers\Api\Admin\FaqController as AdminFaqController;
use App\Http\Controllers\Api\Admin\ContactMessageController as AdminContactMessageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Admin\LicenseRenewalController as AdminLicenseRenewalController;
use App\Http\Controllers\Api\Admin\NurseryController as AdminNurseryController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\Api\Admin\StatsController as AdminStatsController;
use App\Http\Controllers\Api\Admin\AgeGroupController as AdminAgeGroupController;
use App\Http\Controllers\Api\Admin\AreaController as AdminAreaController;
use App\Http\Controllers\Api\Admin\PaymentMethodController as AdminPaymentMethodController;
use App\Http\Controllers\Api\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Api\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Api\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Api\Admin\CancellationPolicyController as AdminCancellationPolicyController;
use App\Http\Controllers\Api\Admin\CancellationRequestController as AdminCancellationRequestController;
use App\Http\Controllers\Api\Admin\ProfitController as AdminProfitController;
use App\Http\Controllers\Api\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Api\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Api\Admin\CommissionSettingController as AdminCommissionSettingController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\EmailVerificationController;
use App\Http\Controllers\Api\Admin\AdminLogController;
use App\Http\Middleware\LogAdminAction;
use App\Http\Controllers\Api\Owner\NurseryController as OwnerNurseryController;
use App\Http\Controllers\Api\Owner\ClassroomController as OwnerClassroomController;
use App\Http\Controllers\Api\Owner\TeacherController as OwnerTeacherController;
use App\Http\Controllers\Api\Owner\BookingController as OwnerBookingController;
use App\Http\Controllers\Api\Owner\ReviewController as OwnerReviewController;
use App\Http\Controllers\Api\Owner\EarningController as OwnerEarningController;
use App\Http\Controllers\Api\Teacher\PasswordController as TeacherPasswordController;
use App\Http\Controllers\Api\Teacher\ClassController as TeacherClassController;
use App\Http\Controllers\Api\Teacher\ActivityController as TeacherActivityController;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Controllers\Api\Teacher\ProfileController as TeacherProfileController;
use App\Http\Controllers\Api\Teacher\ReportController as TeacherReportController;
use App\Http\Controllers\Api\Parents\WorkplaceController as ParentWorkplaceController;
use App\Http\Controllers\Api\Parents\ChildController as ParentChildController;
use App\Http\Controllers\Api\Parents\NurseryController as ParentNurseryController;
use App\Http\Controllers\Api\Parents\BookingController as ParentBookingController;
use App\Http\Controllers\Api\Parents\PaymentController as ParentPaymentController;
use App\Http\Controllers\Api\Parents\PaymentHistoryController;
use App\Http\Controllers\Api\Parents\ReportController as ParentReportController;
use App\Http\Controllers\Api\Parents\ReviewController as ParentReviewController;
use App\Http\Controllers\Api\Parents\TicketController as ParentTicketController;

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('/email/verification/send', [EmailVerificationController::class, 'send'])->middleware('throttle:otp-send');
Route::post('/email/verification/verify', [EmailVerificationController::class, 'verify'])->middleware('throttle:otp-reset');
Route::post('/login', [AuthController::class,'login'])->middleware('throttle:login');

// Called by Stripe, not by a signed in user: the signature is checked inside
Route::post('/stripe/webhook', [StripeWebhookController::class, 'handle'])->middleware('throttle:120,1');
Route::post('/password/otp', [PasswordResetController::class, 'send'])->middleware('throttle:otp-send');
Route::post('/password/reset', [PasswordResetController::class, 'reset'])->middleware('throttle:otp-reset');

// Pages any visitor can open, no account needed
Route::prefix('site')->middleware('throttle:60,1,site')->group(function () {
    Route::get('/nurseries', [SiteNurseryController::class, 'index']);
    Route::get('/nurseries/{nursery}', [SiteNurseryController::class, 'show'])->whereNumber('nursery');
    Route::get('/nurseries/{nursery}/people', [SiteNurseryController::class, 'people'])->whereNumber('nursery');
    Route::get('/pricing', [SitePricingController::class, 'show']);
    Route::get('/stats', [SiteStatsController::class, 'show']);
    Route::get('/faqs', [SiteFaqController::class, 'index']);
    Route::get('/reviews', [SiteReviewController::class, 'index']);
    Route::post('/contact', [SiteContactController::class, 'store'])->middleware('throttle:5,60,site-contact');
});

// Parent, owner and teacher manage their own account here; the admin has a page of their own.
// A teacher still on the temporary password must change it first
Route::middleware(['auth:sanctum', 'role:parent,owner,teacher', EnsurePasswordChanged::class])->prefix('profile')->group(function () {
    Route::get('/', [ProfileController::class, 'show']);
    Route::post('/', [ProfileController::class, 'update'])->middleware('throttle:10,1,profile');
    Route::post('/password', [ProfileController::class, 'password'])->middleware('throttle:6,1,profile-password');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class,'me']);
    Route::post('/logout', [AuthController::class,'logout']);
});


Route::middleware(['auth:sanctum', 'role:admin', LogAdminAction::class])->prefix('admin')->group(function () {
    Route::get('/nurseries', [AdminNurseryController::class, 'index']);
    Route::get('/nurseries/{nursery}', [AdminNurseryController::class, 'show']);
    Route::get('/nurseries/{nursery}/files/{type}', [AdminNurseryController::class, 'file'])->whereIn('type', ['license', 'cr']);
    Route::post('/nurseries/{nursery}/approve', [AdminNurseryController::class, 'approve']);
    Route::post('/nurseries/{nursery}/reject', [AdminNurseryController::class, 'reject']);
    Route::post('/nurseries/{nursery}/suspend', [AdminNurseryController::class, 'suspend']);
    Route::post('/nurseries/{nursery}/activate', [AdminNurseryController::class, 'activate']);
    Route::patch('/nurseries/{nursery}/license', [AdminNurseryController::class, 'updateLicense']);
    Route::put('/nurseries/{nursery}/info', [AdminNurseryController::class, 'updateInfo']);
    Route::delete('/nurseries/{nursery}/description', [AdminNurseryController::class, 'clearDescription']);
    Route::delete('/nurseries/{nursery}/logo', [AdminNurseryController::class, 'clearLogo']);
    Route::delete('/nurseries/{nursery}/images/{image}', [AdminNurseryController::class, 'destroyImage'])->whereNumber('image');
    Route::get('/license-renewals/{renewal}/file', [AdminLicenseRenewalController::class, 'file']);
    Route::post('/license-renewals/{renewal}/approve', [AdminLicenseRenewalController::class, 'approve']);
    Route::post('/license-renewals/{renewal}/reject', [AdminLicenseRenewalController::class, 'reject']);
    Route::get('/users', [AdminUserController::class, 'index']);
    Route::post('/users', [AdminUserController::class, 'store'])->middleware('throttle:6,1,admin-users');
    Route::patch('/users/{user}', [AdminUserController::class, 'update'])->middleware('throttle:6,1,admin-users');
    Route::get('/users/{user}', [AdminUserController::class, 'show']);
    Route::patch('/users/{user}/status', [AdminUserController::class, 'updateStatus']);
    Route::get('/tickets', [AdminTicketController::class, 'index']);
    Route::get('/tickets/{ticket}', [AdminTicketController::class, 'show']);
    Route::patch('/tickets/{ticket}', [AdminTicketController::class, 'update']);
    Route::get('/stats', [AdminStatsController::class, 'index']);
    Route::get('/age-groups', [AdminAgeGroupController::class, 'index']);
    Route::post('/age-groups', [AdminAgeGroupController::class, 'store']);
    Route::put('/age-groups/{ageGroup}', [AdminAgeGroupController::class, 'update']);
    Route::delete('/age-groups/{ageGroup}', [AdminAgeGroupController::class, 'destroy']);

    Route::get('/areas', [AdminAreaController::class, 'index']);
    Route::post('/areas', [AdminAreaController::class, 'store']);
    Route::put('/areas/{area}', [AdminAreaController::class, 'update']);
    Route::delete('/areas/{area}', [AdminAreaController::class, 'destroy']);
    Route::get('/payment-methods', [AdminPaymentMethodController::class, 'index']);
    Route::post('/payment-methods', [AdminPaymentMethodController::class, 'store']);
    Route::put('/payment-methods/{paymentMethod}', [AdminPaymentMethodController::class, 'update']);
    Route::delete('/payment-methods/{paymentMethod}', [AdminPaymentMethodController::class, 'destroy']);
    Route::get('/bookings', [AdminBookingController::class, 'index']);
    Route::get('/bookings/{booking}', [AdminBookingController::class, 'show']);
    Route::patch('/bookings/{booking}/commission', [AdminBookingController::class, 'updateCommission']);
    Route::get('/commission-setting', [AdminCommissionSettingController::class, 'show']);
    Route::put('/commission-setting', [AdminCommissionSettingController::class, 'update']);
    Route::get('/payments', [AdminPaymentController::class, 'index']);
    Route::post('/payments/{payment}/retry-refund', [AdminPaymentController::class, 'retryRefund'])->middleware('throttle:10,1,admin-refund');
    Route::get('/reviews', [AdminReviewController::class, 'index']);
    Route::patch('/reviews/{review}/visibility', [AdminReviewController::class, 'updateVisibility']);
    Route::get('/cancellation-policy', [AdminCancellationPolicyController::class, 'show']);
    Route::put('/cancellation-policy', [AdminCancellationPolicyController::class, 'update']);
    Route::get('/cancellation-requests', [AdminCancellationRequestController::class, 'index']);
    Route::post('/cancellation-requests/{ticket}/approve', [AdminCancellationRequestController::class, 'approve']);
    Route::post('/cancellation-requests/{ticket}/reject', [AdminCancellationRequestController::class, 'reject']);
    Route::get('/profits', [AdminProfitController::class, 'index']);
    Route::get('/profile', [AdminProfileController::class, 'show']);
    Route::post('/profile', [AdminProfileController::class, 'update'])->middleware('throttle:6,1');
    Route::get('/notifications', [AdminNotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [AdminNotificationController::class, 'unreadCount']);
    Route::post('/notifications/read-all', [AdminNotificationController::class, 'markAllRead']);
    Route::patch('/notifications/{notification}/read', [AdminNotificationController::class, 'markRead']);
    Route::get('/logs', [AdminLogController::class, 'index']);
    Route::get('/faqs', [AdminFaqController::class, 'index']);
    Route::post('/faqs', [AdminFaqController::class, 'store']);
    Route::put('/faqs/{faq}', [AdminFaqController::class, 'update']);
    Route::delete('/faqs/{faq}', [AdminFaqController::class, 'destroy']);
    Route::get('/contact-messages', [AdminContactMessageController::class, 'index']);
    Route::patch('/contact-messages/{contactMessage}', [AdminContactMessageController::class, 'update']);


});



Route::middleware(['auth:sanctum', 'role:owner'])->prefix('owner')->group(function () {
    Route::get('/nursery', [OwnerNurseryController::class, 'show']);
    Route::post('/nursery', [OwnerNurseryController::class, 'store'])->middleware('throttle:6,1,owner-nursery');
    Route::post('/nursery/resubmit', [OwnerNurseryController::class, 'resubmit'])->middleware('throttle:6,1,owner-nursery');
    Route::put('/nursery/schedule', [OwnerNurseryController::class, 'updateSchedule']);
    Route::put('/nursery/location', [OwnerNurseryController::class, 'updateLocation']);
    Route::put('/nursery/info', [OwnerNurseryController::class, 'updateInfo']);
    Route::post('/nursery/license-renewal', [OwnerNurseryController::class, 'requestRenewal'])->middleware('throttle:6,1,owner-renewal');
    Route::post('/nursery/profile', [OwnerNurseryController::class, 'updateProfile'])->middleware('throttle:10,1,owner-nursery-images');
    Route::post('/nursery/images', [OwnerNurseryController::class, 'storeImages'])->middleware('throttle:10,1,owner-nursery-images');
    Route::delete('/nursery/images/{image}', [OwnerNurseryController::class, 'destroyImage'])->whereNumber('image');
    Route::get('/classrooms', [OwnerClassroomController::class, 'index']);
    Route::post('/classrooms', [OwnerClassroomController::class, 'store']);
    Route::put('/classrooms/{classroom}', [OwnerClassroomController::class, 'update']);
    Route::delete('/classrooms/{classroom}', [OwnerClassroomController::class, 'destroy']);
    Route::get('/teachers', [OwnerTeacherController::class, 'index']);
    Route::post('/teachers', [OwnerTeacherController::class, 'store']);
    Route::patch('/teachers/{teacher}/classroom', [OwnerTeacherController::class, 'updateClassroom']);
    Route::patch('/teachers/{teacher}', [OwnerTeacherController::class, 'update']);
    Route::post('/teachers/{teacher}/deactivate', [OwnerTeacherController::class, 'deactivate']);
    Route::post('/teachers/{teacher}/activate', [OwnerTeacherController::class, 'activate']);
    Route::post('/teachers/{teacher}/reset-password', [OwnerTeacherController::class, 'resetPassword'])->middleware('throttle:10,1,teacher-reset');
    Route::get('/teachers/{teacher}', [OwnerTeacherController::class, 'show']);
    Route::get('/bookings', [OwnerBookingController::class, 'index']);
    Route::post('/bookings/{booking}/accept', [OwnerBookingController::class, 'accept']);
    Route::post('/bookings/{booking}/reject', [OwnerBookingController::class, 'reject']);
    Route::post('/bookings/{booking}/remove', [OwnerBookingController::class, 'remove']);
    Route::post('/bookings/{booking}/cancel', [OwnerBookingController::class, 'cancel'])->middleware('throttle:10,1,owner-cancel');
    Route::post('/bookings/{booking}/move', [OwnerBookingController::class, 'move'])->middleware('throttle:20,1,owner-move');
    Route::get('/teachers/{teacher}/cv', [OwnerTeacherController::class, 'cv']);
    Route::get('/teachers/{teacher}/certificates/{certificate}/file', [OwnerTeacherController::class, 'certificate']);
    Route::get('/reviews', [OwnerReviewController::class, 'index']);
    Route::post('/reviews/{review}/reply', [OwnerReviewController::class, 'reply']);
    Route::get('/earnings', [OwnerEarningController::class, 'index']);
    Route::get('/notifications', [AdminNotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [AdminNotificationController::class, 'unreadCount']);
    Route::post('/notifications/read-all', [AdminNotificationController::class, 'markAllRead']);
    Route::patch('/notifications/{notification}/read', [AdminNotificationController::class, 'markRead']);
    Route::get('/tickets', [SupportTicketController::class, 'index']);
    Route::post('/tickets', [SupportTicketController::class, 'store'])->middleware('throttle:5,60,owner-ticket');
    Route::post('/tickets/{ticket}/withdraw', [SupportTicketController::class, 'withdraw']);

});



Route::middleware(['auth:sanctum', 'role:teacher'])->prefix('teacher')->group(function () {
    Route::post('/password', [TeacherPasswordController::class, 'update'])->middleware('throttle:6,1,teacher-password');

    // Everything else waits until the temporary password is replaced
    Route::middleware(EnsurePasswordChanged::class)->group(function () {
        Route::get('/class', [TeacherClassController::class, 'today']);
        Route::get('/notifications', [AdminNotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [AdminNotificationController::class, 'unreadCount']);
        Route::post('/notifications/read-all', [AdminNotificationController::class, 'markAllRead']);
        Route::patch('/notifications/{notification}/read', [AdminNotificationController::class, 'markRead']);
        Route::get('/tickets', [SupportTicketController::class, 'index']);
        Route::post('/tickets', [SupportTicketController::class, 'store'])->middleware('throttle:5,60,teacher-ticket');
        Route::post('/tickets/{ticket}/withdraw', [SupportTicketController::class, 'withdraw']);
        Route::get('/profile', [TeacherProfileController::class, 'show']);
        Route::post('/profile', [TeacherProfileController::class, 'update'])->middleware('throttle:10,1,teacher-profile');
        Route::post('/certificates', [TeacherProfileController::class, 'storeCertificate'])->middleware('throttle:10,1,teacher-profile');
        Route::post('/attendance/{child}/check-in', [TeacherClassController::class, 'checkIn']);
        Route::post('/attendance/{child}/check-out', [TeacherClassController::class, 'checkOut']);
        Route::delete('/attendance/{child}', [TeacherClassController::class, 'undo']);
        Route::get('/report', [TeacherReportController::class, 'show']);
        Route::put('/report', [TeacherReportController::class, 'save']);
        Route::put('/report/children/{child}', [TeacherReportController::class, 'saveChild']);
        Route::post('/alerts/{child}', [TeacherClassController::class, 'alert']);
        Route::get('/activities', [TeacherActivityController::class, 'index']);
        Route::post('/activities', [TeacherActivityController::class, 'store'])->middleware('throttle:30,1,teacher-activity');
        Route::put('/activities/{activity}', [TeacherActivityController::class, 'update']);
        Route::delete('/activities/{activity}', [TeacherActivityController::class, 'destroy']);
        Route::post('/activities/generate', [TeacherActivityController::class, 'generate'])->middleware('throttle:4,1,teacher-ai');
        Route::patch('/activities/{activity}/schedule', [TeacherActivityController::class, 'schedule']);
        Route::patch('/activities/{activity}/status', [TeacherActivityController::class, 'status']);
        Route::patch('/activities/{activity}/rating', [TeacherActivityController::class, 'rating']);

    });
});



Route::middleware(['auth:sanctum', 'role:parent'])->prefix('parent')->group(function () {
    Route::get('/cancellation-policy', [ParentCancellationPolicyController::class, 'show']);
    Route::get('/workplace', [ParentWorkplaceController::class, 'show']);
    Route::put('/workplace', [ParentWorkplaceController::class, 'update']);
    Route::get('/children', [ParentChildController::class, 'index']);
    Route::post('/children', [ParentChildController::class, 'store']);
    Route::put('/children/{child}', [ParentChildController::class, 'update']);
    Route::delete('/children/{child}', [ParentChildController::class, 'destroy']);
    Route::post('/children/{child}/photo', [ParentChildController::class, 'storePhoto'])->middleware('throttle:10,1,child-photo');
    Route::delete('/children/{child}/photo', [ParentChildController::class, 'destroyPhoto']);
    Route::get('/nurseries', [ParentNurseryController::class, 'index']);
    Route::get('/nurseries/{nursery}/reviews', [ParentNurseryController::class, 'reviews']);
    Route::get('/nurseries/{nursery}/teachers', [ParentNurseryController::class, 'teachers']);
    Route::get('/bookings', [ParentBookingController::class, 'index']);
    Route::post('/bookings', [ParentBookingController::class, 'store']);
    Route::post('/bookings/{booking}/checkout', [ParentPaymentController::class, 'checkout']);
    Route::post('/bookings/{booking}/resume', [ParentBookingController::class, 'resume']);
    Route::post('/bookings/{booking}/cancel', [ParentBookingController::class, 'cancel'])->middleware('throttle:10,1,parent-cancel');
    Route::post('/payments/confirm', [ParentPaymentController::class, 'confirm']);
    Route::get('/payments', [PaymentHistoryController::class, 'index']);
    Route::get('/payments/{payment}/receipt', [PaymentHistoryController::class, 'receipt']);
    Route::get('/children/{child}/report', [ParentReportController::class, 'show']);
    Route::get('/notifications', [AdminNotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [AdminNotificationController::class, 'unreadCount']);
    Route::post('/notifications/read-all', [AdminNotificationController::class, 'markAllRead']);
    Route::patch('/notifications/{notification}/read', [AdminNotificationController::class, 'markRead']);
    Route::post('/bookings/{booking}/review', [ParentReviewController::class, 'store']);
    Route::put('/reviews/{review}', [ParentReviewController::class, 'update']);
    Route::delete('/reviews/{review}', [ParentReviewController::class, 'destroy']);
    Route::get('/tickets', [ParentTicketController::class, 'index']);
    Route::post('/tickets', [ParentTicketController::class, 'store']);
    Route::post('/tickets/{ticket}/withdraw', [ParentTicketController::class, 'withdraw']);

});