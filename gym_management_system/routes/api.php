<?php

use App\Http\Controllers\Api\Admin\ClassSessionController as AdminClassSessionController;
use App\Http\Controllers\Api\Admin\FaqController as AdminFaqController;
use App\Http\Controllers\Api\Admin\HelpTopicController as AdminHelpTopicController;
use App\Http\Controllers\Api\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\Api\Admin\MembershipApplicationController as AdminMembershipApplicationController;
use App\Http\Controllers\Api\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Api\Admin\PricingPlanController as AdminPricingPlanController;
use App\Http\Controllers\Api\Admin\ProgramController as AdminProgramController;
use App\Http\Controllers\Api\Admin\RfidAttendanceController as AdminRfidAttendanceController;
use App\Http\Controllers\Api\Admin\StaffController as AdminStaffController;
use App\Http\Controllers\Api\Admin\TestimonialController as AdminTestimonialController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MemberClassBookingController;
use App\Http\Controllers\Api\MemberDashboardController;
use App\Http\Controllers\Api\MemberHelpController;
use App\Http\Controllers\Api\MemberMembershipController;
use App\Http\Controllers\Api\MemberPaymentController;
use App\Http\Controllers\Api\MemberProfileController;
use App\Http\Controllers\Api\MemberProgramController;
use App\Http\Controllers\Api\PublicContentController;
use App\Http\Controllers\Api\RfidAttendanceController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});


Route::get('/programs', [PublicContentController::class, 'programs']);
Route::get('/pricing/plans', [PublicContentController::class, 'pricingPlans']);
Route::get('/faqs', [PublicContentController::class, 'faqs']);
Route::get('/testimonials', [PublicContentController::class, 'testimonials']);
Route::get('/stats', [PublicContentController::class, 'stats']);
Route::post('/rfid/attendance/scan', [RfidAttendanceController::class, 'scan']);
Route::match(['GET', 'POST'], '/payments/esewa/success', [MemberPaymentController::class, 'esewaSuccess']);
Route::match(['GET', 'POST'], '/payments/esewa/failure', [MemberPaymentController::class, 'esewaFailure']);
Route::match(['GET', 'POST'], '/payments/khalti/callback', [MemberPaymentController::class, 'khaltiCallback']);

Route::middleware('auth:sanctum')->prefix('member')->group(function (): void {
    Route::get('/dashboard', [MemberDashboardController::class, 'index']);

    Route::get('/membership', [MemberMembershipController::class, 'show']);
    Route::put('/membership', [MemberMembershipController::class, 'upsert']);

    Route::get('/classes/sessions', [MemberClassBookingController::class, 'sessions']);
    Route::get('/classes/bookings', [MemberClassBookingController::class, 'index']);
    Route::post('/classes/bookings', [MemberClassBookingController::class, 'store']);
    Route::delete('/classes/bookings/{booking}', [MemberClassBookingController::class, 'destroy']);

    Route::get('/payments', [MemberPaymentController::class, 'index']);
    Route::post('/payments/checkout', [MemberPaymentController::class, 'checkout']);
    Route::post('/payments/esewa/verify', [MemberPaymentController::class, 'verifyEsewa']);
    Route::post('/payments/khalti/verify', [MemberPaymentController::class, 'verifyKhalti']);
    Route::get('/payments/invoices', [MemberPaymentController::class, 'invoices']);
    Route::get('/payments/{payment}', [MemberPaymentController::class, 'show']);

    Route::get('/profile', [MemberProfileController::class, 'show']);
    Route::patch('/profile', [MemberProfileController::class, 'update']);
    Route::patch('/settings', [MemberProfileController::class, 'updateSettings']);

    Route::get('/programs', [MemberProgramController::class, 'index']);

    Route::get('/help/topics', [MemberHelpController::class, 'topics']);
    Route::get('/help/tickets', [MemberHelpController::class, 'indexTickets']);
    Route::post('/help/tickets', [MemberHelpController::class, 'storeTicket']);
});

Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function (): void {
    Route::apiResource('members', AdminMemberController::class);
    Route::apiResource('staff', AdminStaffController::class);
    Route::apiResource('membership-applications', AdminMembershipApplicationController::class);
    Route::apiResource('programs', AdminProgramController::class);
    Route::apiResource('pricing-plans', AdminPricingPlanController::class);
    Route::apiResource('faqs', AdminFaqController::class);
    Route::apiResource('testimonials', AdminTestimonialController::class);
    Route::apiResource('class-sessions', AdminClassSessionController::class);
    Route::apiResource('payments', AdminPaymentController::class);
    Route::apiResource('help-topics', AdminHelpTopicController::class);
    Route::get('rfid/attendance/logs', [AdminRfidAttendanceController::class, 'index']);
    Route::get('rfid/attendance/stats', [AdminRfidAttendanceController::class, 'stats']);
});
