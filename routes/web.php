<?php

use App\Http\Controllers\ArisanController;
use App\Http\Controllers\CooperativeController as C;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [C::class, 'login'])->name('login');
Route::post('/login', [C::class, 'authenticate'])->middleware('throttle:6,1');
Route::middleware('auth')->group(function () {
    Route::post('/logout', [C::class, 'logout']);
    Route::get('/', fn () => redirect('/dashboard'));
    Route::post('/action/member', [MemberController::class, 'save'])->name('members.save');
    Route::get('/payments/members', [PaymentController::class, 'members'])->name('payments.members');
    Route::get('/payments/members/{member}/items', [PaymentController::class, 'items'])->whereNumber('member')->name('payments.items');
    Route::post('/action/bill-component', [PaymentController::class, 'addComponent'])->name('bills.components.store');
    Route::post('/action/pay', [PaymentController::class, 'save'])->name('payments.save');
    Route::post('/loans/preview', [LoanController::class, 'preview'])->name('loans.preview');
    Route::post('/loans', [LoanController::class, 'store'])->name('loans.store');
    Route::post('/loans/{loan}/disburse', [LoanController::class, 'disburse'])->name('loans.disburse');
    Route::post('/loans/{loan}/cancel', [LoanController::class, 'cancel'])->name('loans.cancel');
    Route::post('/installments/{installment}/penalty', [LoanController::class, 'penalty'])->name('loans.penalty');
    Route::post('/penalties/{item}/waive', [LoanController::class, 'waive'])->name('loans.waive');
    Route::post('/arisan-programs', [ArisanController::class, 'store'])->name('arisan.store');
    Route::post('/arisan-programs/{program}/participants', [ArisanController::class, 'participants'])->name('arisan.participants');
    Route::post('/arisan-programs/{program}/start', [ArisanController::class, 'start'])->name('arisan.start');
    Route::post('/arisan-programs/{program}/meetings', [ArisanController::class, 'meeting'])->name('arisan.meeting');
    Route::post('/arisan-meetings/{meeting}/recipients', [ArisanController::class, 'recipients'])->name('arisan.recipients');
    Route::post('/arisan-recipients/{recipient}/purchase', [ArisanController::class, 'purchase'])->name('arisan.purchase');
    Route::post('/arisan-recipients/{recipient}/deliver', [ArisanController::class, 'deliver'])->name('arisan.deliver');
    Route::post('/arisan-programs/{program}/complete', [ArisanController::class, 'complete'])->name('arisan.complete');
    Route::get('/laporan/cetak', [C::class, 'printReport'])->name('reports.print');
    Route::post('/action/{action}', [C::class, 'mutate']);
    Route::get('/{page}/{id?}', [C::class, 'page'])->whereNumber('id');
});
