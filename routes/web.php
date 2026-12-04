<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookCopyController;
use App\Http\Controllers\CategoryController;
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
