<?php

use App\Http\Controllers\Api\MemberPaymentController;
use App\Http\Controllers\EsewaPaymentPageController;
use App\Http\Controllers\KhaltiPaymentPageController;
use App\Livewire\Dashboard\AnalyticsIndex;
use App\Livewire\Dashboard\ClassSchedulingIndex;
use App\Livewire\Dashboard\FinanceBudgetsIndex;
use App\Livewire\Dashboard\FinanceOverviewIndex;
use App\Livewire\Dashboard\FinanceProfitLossIndex;
use App\Livewire\Dashboard\FinanceReportsIndex;
use App\Livewire\Dashboard\FinanceTransactionsIndex;
use App\Livewire\Dashboard\HelpIndex;
use App\Livewire\Dashboard\MembershipApplicationsIndex;
use App\Livewire\Dashboard\MembersIndex;
use App\Livewire\Dashboard\Overview;
use App\Livewire\Dashboard\PricingPlansIndex;
use App\Livewire\Dashboard\ProgramsIndex;
use App\Livewire\Dashboard\ProgramTaxonomyIndex;
use App\Livewire\Dashboard\RetentionIndex;
use App\Livewire\Dashboard\RoleEdit;
use App\Livewire\Dashboard\RfidAttendanceIndex;
use App\Livewire\Dashboard\RolesIndex;
use App\Livewire\Dashboard\SettingsIndex;
use App\Livewire\Dashboard\StaffIndex;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::match(['GET', 'POST'], '/payments/esewa/callback/success', [MemberPaymentController::class, 'esewaSuccess'])
    ->name('payments.esewa.callback.success');
Route::match(['GET', 'POST'], '/payments/esewa/callback/failure', [MemberPaymentController::class, 'esewaFailure'])
    ->name('payments.esewa.callback.failure');
Route::get('/payments/esewa/result', [EsewaPaymentPageController::class, 'result'])
    ->name('payments.esewa.result');
Route::match(['GET', 'POST'], '/payments/khalti/callback', [MemberPaymentController::class, 'khaltiCallback'])
    ->name('payments.khalti.callback');
Route::get('/payments/khalti/result', [KhaltiPaymentPageController::class, 'result'])
    ->name('payments.khalti.result');

Route::middleware(['auth'])->prefix('admin')->name('dashboard.')->group(function (): void {
    Route::get('/', Overview::class)->name('index')->middleware('permission:dashboard.view');
    Route::get('/analytics', AnalyticsIndex::class)->name('analytics')->middleware('permission:analytics.view');
    Route::get('/members', MembersIndex::class)->name('members')->middleware('permission:members.view');
    Route::get('/rfid-attendance', RfidAttendanceIndex::class)->name('rfid-attendance')->middleware('permission:members.view');
    Route::get('/staff', StaffIndex::class)->name('staff')->middleware('permission:staff.view');
    Route::get('/class-scheduling', ClassSchedulingIndex::class)->name('class-scheduling')->middleware('permission:programs.view');
    Route::get('/programs', ProgramsIndex::class)->name('programs')->middleware('permission:programs.view');
    Route::get('/program-taxonomy', ProgramTaxonomyIndex::class)->name('program-taxonomy')->middleware('permission:program_taxonomy.view');
    Route::get('/pricing-plans', PricingPlansIndex::class)->name('pricing-plans')->middleware('permission:pricing_plans.view');
    Route::get('/membership-applications', MembershipApplicationsIndex::class)->name('membership-applications')->middleware('permission:membership_applications.view');
    Route::get('/retention', RetentionIndex::class)->name('retention')->middleware('permission:retention.view');
    Route::get('/finance/overview', FinanceOverviewIndex::class)->name('finance.overview')->middleware('permission:finance_overview.view');
    Route::get('/finance/reports', FinanceReportsIndex::class)->name('finance.reports')->middleware('permission:finance_reports.view');
    Route::get('/finance/profit-loss', FinanceProfitLossIndex::class)->name('finance.profit-loss')->middleware('permission:finance_profit_loss.view');
    Route::get('/finance/transactions', FinanceTransactionsIndex::class)->name('finance.transactions')->middleware('permission:finance_transactions.view');
    Route::get('/finance/budgets', FinanceBudgetsIndex::class)->name('finance.budgets')->middleware('permission:finance_budgets.view');
    Route::get('/settings', SettingsIndex::class)->name('settings')->middleware('permission:settings.view');
    Route::get('/help', HelpIndex::class)->name('help')->middleware('permission:help.view');
    Route::get('/roles', RolesIndex::class)->name('roles.index')->middleware('permission:roles.list');
    Route::get('/roles/{role}/edit', RoleEdit::class)->name('roles.edit')->middleware('permission:roles.edit');
});

Route::middleware(['auth'])->group(function (): void {
    Route::redirect('/dashboard', '/admin')->name('dashboard');
    Route::redirect('/dashboard/analytics', '/admin/analytics')->name('dashboard.analytics');
    Route::redirect('/dashboard/members', '/admin/members')->name('dashboard.members');
    Route::redirect('/dashboard/rfid-attendance', '/admin/rfid-attendance')->name('dashboard.rfid-attendance');
    Route::redirect('/dashboard/staff', '/admin/staff')->name('dashboard.staff');
    Route::redirect('/dashboard/class-scheduling', '/admin/class-scheduling')->name('dashboard.class-scheduling');
    Route::redirect('/dashboard/programs', '/admin/programs')->name('dashboard.programs');
    Route::redirect('/dashboard/program-taxonomy', '/admin/program-taxonomy')->name('dashboard.program-taxonomy');
    Route::redirect('/dashboard/pricing-plans', '/admin/pricing-plans')->name('dashboard.pricing-plans');
    Route::redirect('/dashboard/membership-applications', '/admin/membership-applications')->name('dashboard.membership-applications');
    Route::redirect('/dashboard/retention', '/admin/retention')->name('dashboard.retention');
    Route::redirect('/dashboard/finance/overview', '/admin/finance/overview')->name('dashboard.finance.overview');
    Route::redirect('/dashboard/finance/reports', '/admin/finance/reports')->name('dashboard.finance.reports');
    Route::redirect('/dashboard/finance/profit-loss', '/admin/finance/profit-loss')->name('dashboard.finance.profit-loss');
    Route::redirect('/dashboard/finance/transactions', '/admin/finance/transactions')->name('dashboard.finance.transactions');
    Route::redirect('/dashboard/finance/budgets', '/admin/finance/budgets')->name('dashboard.finance.budgets');
    Route::redirect('/dashboard/settings', '/admin/settings')->name('dashboard.settings');
    Route::redirect('/dashboard/help', '/admin/help')->name('dashboard.help');
    Route::redirect('/dashboard/roles', '/admin/roles')->name('dashboard.roles');

    Route::view('profile', 'profile')->name('profile');
});

require __DIR__.'/auth.php';
