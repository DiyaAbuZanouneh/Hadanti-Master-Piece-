<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'landing');
Route::view('/login', 'auth.login')->name('login');
Route::view('/register', 'auth.register');
Route::view('/verify-email', 'auth.verify-email');
Route::view('/owner', 'owner.nursery.index');
Route::view('/owner/classrooms', 'owner.classrooms.index');
Route::view('/owner/teachers', 'owner.teachers.index');
Route::view('/owner/bookings', 'owner.bookings.index');
Route::view('/owner/reviews', 'owner.reviews.index');
Route::view('/owner/earnings', 'owner.earnings.index');
Route::view('/teacher/password', 'teacher.password');
Route::view('/teacher', 'teacher.index');
Route::view('/teacher/report', 'teacher.report');
Route::view('/parent/workplace', 'parent.workplace');
Route::view('/admin/login', 'admin.login');
Route::view('/admin', 'admin.dashboard');
Route::view('/admin/nurseries', 'admin.nurseries.index');
Route::view('/admin/users', 'admin.users.index');
Route::view('/admin/tickets', 'admin.tickets.index');
Route::view('/admin/age-groups', 'admin.age-groups.index');
Route::view('/admin/bookings', 'admin.bookings.index');
Route::view('/parent/children', 'parent.children');
Route::view('/parent/nurseries', 'parent.nurseries');
Route::view('/admin/payments', 'admin.payments.index');
Route::view('/admin/reviews', 'admin.reviews.index');
Route::view('/teacher/profile', 'teacher.profile');
Route::view('/admin/commissions', 'admin.commissions.index');
Route::view('/admin/cancellation-policy', 'admin.cancellation-policy.index');
Route::view('/admin/cancellation-requests', 'admin.cancellation-requests.index');
Route::view('/admin/profits', 'admin.profits.index');
Route::view('/admin/logs', 'admin.logs.index');
Route::view('/admin/profile', 'admin.profile.index');
Route::view('/admin/notifications', 'admin.notifications.index');
Route::view('/admin/forgot-password', 'admin.forgot-password');