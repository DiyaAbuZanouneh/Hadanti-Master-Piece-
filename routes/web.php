<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'landing');
Route::view('/nurseries', 'site.nurseries');
Route::view('/pricing', 'site.pricing');
Route::view('/for-nurseries', 'site.for-nurseries');
Route::view('/contact', 'site.contact');
Route::view('/faq', 'site.faq');
Route::view('/login', 'auth.login')->name('login');
Route::view('/register', 'auth.register');
Route::view('/verify-email', 'auth.verify-email');
Route::view('/owner', 'owner.nursery.index');
Route::view('/owner/classrooms', 'owner.classrooms.index');
Route::view('/owner/teachers', 'owner.teachers.index');
Route::view('/owner/bookings', 'owner.bookings.index');
Route::view('/owner/reviews', 'owner.reviews.index');
Route::view('/owner/earnings', 'owner.earnings.index');
Route::view('/owner/notifications', 'owner.notifications.index');
Route::view('/owner/profile', 'owner.profile');
Route::view('/owner/support', 'owner.support');
Route::view('/parent/profile', 'parent.workplace'); // the first section, under the account boxes
Route::view('/teacher/password', 'teacher.password');
Route::view('/teacher', 'teacher.index');
Route::view('/teacher/report', 'teacher.report');
Route::view('/teacher/activities', 'teacher.activities');
Route::view('/parent/workplace', 'parent.workplace');
Route::view('/admin/login', 'admin.login');
Route::view('/admin', 'admin.dashboard');
Route::view('/admin/nurseries', 'admin.nurseries.index');
Route::view('/admin/users', 'admin.users.index');
Route::view('/admin/tickets', 'admin.tickets.index');
Route::view('/admin/age-groups', 'admin.age-groups.index');
Route::view('/admin/faqs', 'admin.faqs.index');
Route::view('/admin/contact-messages', 'admin.contact-messages.index');
Route::view('/admin/bookings', 'admin.bookings.index');
Route::view('/parent/children', 'parent.children');
Route::view('/parent/nurseries', 'parent.nurseries');
Route::view('/parent/bookings', 'parent.bookings');
Route::view('/parent/report', 'parent.report');
Route::view('/parent/notifications', 'parent.notifications');
Route::view('/parent/tickets', 'parent.tickets');
Route::view('/parent/payments', 'parent.payments');
Route::view('/admin/payments', 'admin.payments.index');
Route::view('/admin/reviews', 'admin.reviews.index');
Route::view('/teacher/profile', 'teacher.index'); // the first section, under the account boxes
Route::view('/teacher/info', 'teacher.info');
Route::view('/teacher/support', 'teacher.support');
Route::view('/admin/commissions', 'admin.commissions.index');
Route::view('/admin/cancellation-policy', 'admin.cancellation-policy.index');
Route::view('/admin/cancellation-requests', 'admin.cancellation-requests.index');
Route::view('/admin/profits', 'admin.profits.index');
Route::view('/admin/logs', 'admin.logs.index');
Route::view('/admin/profile', 'admin.profile.index');
Route::view('/admin/notifications', 'admin.notifications.index');
Route::view('/forgot-password', 'auth.forgot-password');
Route::redirect('/admin/forgot-password', '/forgot-password?from=admin');