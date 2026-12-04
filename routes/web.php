<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookCopyController;
use App\Http\Controllers\CalendarExceptionController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\LibrarySettingsController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\OperatingHoursController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReservationController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/books')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::resource('books', BookController::class)
    ->only(['index', 'show', 'create', 'store', 'edit', 'update'])
    ->middlewareFor(['create', 'store'], ['auth', 'can:books.create'])
    ->middlewareFor(['edit', 'update'], ['auth', 'can:books.update']);

Route::resource('authors', AuthorController::class)
    ->only(['index', 'show', 'create', 'store', 'edit', 'update'])
    ->middlewareFor(['create', 'store'], ['auth', 'can:authors.create'])
    ->middlewareFor(['edit', 'update'], ['auth', 'can:authors.update']);

Route::resource('categories', CategoryController::class)
    ->only(['index', 'show', 'create', 'store', 'edit', 'update'])
    ->middlewareFor(['create', 'store'], ['auth', 'can:categories.create'])
    ->middlewareFor(['edit', 'update'], ['auth', 'can:categories.update']);

Route::resource('books.copies', BookCopyController::class)
    ->only(['create', 'store', 'edit', 'update'])
    ->scoped(['copy' => 'id'])
    ->middlewareFor(['create', 'store'], ['auth', 'can:copies.create'])
    ->middlewareFor(['edit', 'update'], ['auth', 'can:copies.update']);

Route::patch('/books/{book}/copies/{copy}/withdraw', [BookCopyController::class, 'withdraw'])
    ->scopeBindings()
    ->middleware(['auth', 'can:copies.update'])
    ->name('books.copies.withdraw');

Route::middleware('auth')->group(function (): void {
    Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
    Route::get('/loans/create', [LoanController::class, 'create'])
        ->middleware('can:borrowings.create')
        ->name('loans.create');
    Route::post('/loans', [LoanController::class, 'store'])->name('loans.store');
    Route::patch('/loans/{loan}/renew', [LoanController::class, 'renew'])->name('loans.renew');
    Route::patch('/loans/{loan}/return', [LoanController::class, 'return'])->name('loans.return');

    Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::post('/books/{book}/reservations', [ReservationController::class, 'store'])
        ->name('books.reservations.store');
    Route::patch('/reservations/{reservation}/allocate', [ReservationController::class, 'allocate'])
        ->name('reservations.allocate');
    Route::patch('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])
        ->name('reservations.cancel');

    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/create', [PaymentController::class, 'create'])
        ->middleware('can:payments.create')
        ->name('payments.create');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');

    Route::get('/settings', [LibrarySettingsController::class, 'edit'])
        ->middleware('can:settings.view')
        ->name('settings.edit');
    Route::put('/settings', [LibrarySettingsController::class, 'update'])->name('settings.update');
    Route::put('/settings/operating-hours', [OperatingHoursController::class, 'update'])
        ->name('settings.operating-hours.update');
    Route::post('/settings/calendar-exceptions', [CalendarExceptionController::class, 'store'])
        ->name('settings.calendar-exceptions.store');
    Route::patch('/settings/calendar-exceptions/{calendarException}/deactivate', [CalendarExceptionController::class, 'deactivate'])
        ->name('settings.calendar-exceptions.deactivate');
});
