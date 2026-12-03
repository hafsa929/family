<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ContributionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

$period = ['period' => 'month|year', 'value' => '\d{4}(-\d{2})?'];

/*
| تسجيل الدخول (محدود بـ 5 محاولات في الدقيقة)
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.authenticate');
});

/*
| روابط المشاركة العامة (موقّعة وصالحة 30 يوماً) — يفتحها العضو بدون حساب
*/
Route::middleware(['signed', 'throttle:30,1'])->prefix('share')->group(function () use ($period) {
    Route::get('/statement/{member}', [UserController::class, 'sharedStatement'])->name('share.statement');
    Route::get('/report/{period}/{value}', [ContributionController::class, 'shared'])->where($period)->name('share.report');
    Route::get('/expenses', [FinanceController::class, 'sharedExpenses'])->name('share.expenses');
});

/*
| لوحة الإدارة
*/
Route::middleware(['auth', 'admin'])->group(function () use ($period) {
    Route::redirect('/', '/dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // الأعضاء
    Route::get('/members', [UserController::class, 'index'])->name('members');
    Route::post('/members', [UserController::class, 'store'])->name('members.store');
    Route::put('/members/{member}', [UserController::class, 'update'])->name('members.update');
    Route::get('/members/{member}/statement', [UserController::class, 'statement'])->name('members.statement');
    Route::get('/members/{member}/statement/print', [UserController::class, 'statementPdf'])->name('members.statement.pdf');
    Route::redirect('/members/{member}/statement.pdf', '/members/{member}/statement/print');

    // الاشتراكات
    Route::get('/contributions', [ContributionController::class, 'index'])->name('contributions');
    Route::post('/contributions/generate', [ContributionController::class, 'generate'])->name('contributions.generate');
    Route::post('/contributions/{contribution}/pay', [ContributionController::class, 'pay'])->name('contributions.pay');
    Route::put('/contributions/{contribution}/payment', [ContributionController::class, 'updatePayment'])->name('contributions.updatePayment');

    // التقارير
    Route::get('/reports/{period}/{value}/print', [ContributionController::class, 'print'])->where($period)->name('reports.print');
    Route::get('/reports/{period}/{value}/pdf', [ContributionController::class, 'downloadPdf'])->where($period)->name('reports.pdf');

    // المالية
    Route::get('/finance', [FinanceController::class, 'index'])->name('finance');
    Route::post('/finance/expenses', [FinanceController::class, 'store'])->name('expenses.store');
    Route::get('/finance/expenses/print', [FinanceController::class, 'printExpenses'])->name('expenses.print');
    Route::get('/finance/backup', [FinanceController::class, 'backup'])->name('backup');

    // الروابط القديمة
    Route::redirect('/tables', '/members');
    Route::redirect('/virtual-reality', '/contributions');
    Route::redirect('/billing', '/finance');
});
