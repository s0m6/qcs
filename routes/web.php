<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CategoryItemController;
use App\Http\Controllers\PriceApprovalController;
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
    Route::post('/categories/{category}/items/import-preview', [CategoryItemController::class, 'importPreview'])->name('categories.items.import-preview');
    Route::post('/categories/{category}/items/import-confirm', [CategoryItemController::class, 'importConfirm'])->name('categories.items.import-confirm');
    Route::put('/categories/{category}/items/{item}', [CategoryItemController::class, 'update'])->name('categories.items.update');
    Route::delete('/categories/{category}/items/{item}', [CategoryItemController::class, 'destroy'])->name('categories.items.destroy');

    // Quotes & Prices & Lock/Unlock & Attachments
    Route::post('/categories/{category}/quotes', [QuoteController::class, 'store'])->name('categories.quotes.store');
    Route::put('/categories/{category}/quotes/{quote}', [QuoteController::class, 'update'])->name('categories.quotes.update');
    Route::post('/categories/{category}/quotes/{quote}/prices', [QuoteController::class, 'savePrices'])->name('categories.quotes.prices');
    Route::post('/categories/{category}/quotes/{quote}/lock', [QuoteController::class, 'lock'])->name('categories.quotes.lock');
    Route::post('/categories/{category}/quotes/{quote}/unlock', [QuoteController::class, 'unlock'])->name('categories.quotes.unlock');
    Route::delete('/categories/{category}/quotes/{quote}', [QuoteController::class, 'destroy'])->name('categories.quotes.destroy');
    Route::get('/categories/{category}/quotes/{quote}/attachments/{attachment}', [QuoteController::class, 'downloadAttachment'])->name('categories.quotes.attachments.download');

    // Quote Comparison & Price Approvals
    Route::match(['get', 'post'], '/categories/{category}/compare', [QuoteComparisonController::class, 'compare'])->name('categories.compare');
    Route::post('/categories/{category}/price-approvals', [PriceApprovalController::class, 'store'])->name('categories.price-approvals.store');
    Route::get('/categories/{category}/price-approvals/{priceApproval}', [PriceApprovalController::class, 'show'])->name('categories.price-approvals.show');
    Route::post('/categories/{category}/price-approvals/{priceApproval}/pdf', [PriceApprovalController::class, 'pdf'])->name('categories.price-approvals.pdf');
    Route::delete('/categories/{category}/price-approvals/{priceApproval}', [PriceApprovalController::class, 'destroy'])->name('categories.price-approvals.destroy');

    // Users & Permissions Management
    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('roles', RoleController::class)->only(['index', 'store', 'update', 'destroy']);
});
