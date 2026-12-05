<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Billplz webhook: new path + legacy paths (a 301 would drop the POST body, so these are real routes).
Route::post('webhooks/billplz', \App\Http\Controllers\BillplzCallbackController::class)->name('billplz.callback');
foreach (['auth/callback.php', 'admin/callback.php', 'agm2025/callback.php'] as $legacy) {
    Route::post($legacy, \App\Http\Controllers\BillplzCallbackController::class);
}

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
