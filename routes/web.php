<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CategoryItemController;
use App\Http\Controllers\QuoteComparisonController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.submit');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/', [CategoryController::class, 'index'])->name('home');

    // Categories & Matrix Workspace
    Route::resource('categories', CategoryController::class)->except(['create', 'edit']);

    // Category Items
    Route::post('/categories/{category}/items', [CategoryItemController::class, 'store'])->name('categories.items.store');
    Route::put('/categories/{category}/items/{item}', [CategoryItemController::class, 'update'])->name('categories.items.update');
    Route::delete('/categories/{category}/items/{item}', [CategoryItemController::class, 'destroy'])->name('categories.items.destroy');

    // Quotes & Prices & Approval & Attachments
    Route::post('/categories/{category}/quotes', [QuoteController::class, 'store'])->name('categories.quotes.store');
    Route::put('/categories/{category}/quotes/{quote}', [QuoteController::class, 'update'])->name('categories.quotes.update');
    Route::post('/categories/{category}/quotes/{quote}/prices', [QuoteController::class, 'savePrices'])->name('categories.quotes.prices');
    Route::post('/categories/{category}/quotes/{quote}/approve', [QuoteController::class, 'approve'])->name('categories.quotes.approve');
    Route::delete('/categories/{category}/quotes/{quote}', [QuoteController::class, 'destroy'])->name('categories.quotes.destroy');
    Route::get('/categories/{category}/quotes/{quote}/attachments/{attachment}', [QuoteController::class, 'downloadAttachment'])->name('categories.quotes.attachments.download');

    // Quote Comparison (opens in new tab)
    Route::match(['get', 'post'], '/categories/{category}/compare', [QuoteComparisonController::class, 'compare'])->name('categories.compare');

    // Users & Permissions Management
    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('roles', RoleController::class)->only(['index', 'store', 'update', 'destroy']);
});
