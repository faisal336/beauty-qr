<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QrController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }
    return view('landing');
})->name('home');

// Dashboard (owner area)
Route::middleware(['auth'])->prefix('dashboard')->name('dashboard')->group(function () {
    // Overview + profile: accessible even before restaurant exists
    Route::get('/', fn () => view('dashboard'))->name('');
    Route::view('/profile', 'dashboard.profile')->name('.profile');

    // Everything below requires a restaurant
    Route::middleware('restaurant')->group(function () {
        // Always accessible (even after trial ends) so the user can see
        // their data, read reviews and upgrade their plan.
        Route::view('/reviews',   'dashboard.reviews')->name('.reviews');
        Route::view('/analytics', 'dashboard.analytics')->name('.analytics');
        Route::view('/settings',  'dashboard.settings')->name('.settings');

        // Content-editing + QR generation require an active trial or paid plan.
        Route::middleware('subscription')->group(function () {
            Route::view('/menu', 'dashboard.menu')->name('.menu');

            Route::view('/qr', 'dashboard.qr')->name('.qr');
            Route::get('/qr/{qr:slug}/svg',     [QrController::class, 'downloadSvg'])->name('.qr.svg');
            Route::get('/qr/{qr:slug}/pdf',     [QrController::class, 'downloadPdf'])->name('.qr.pdf');
            Route::get('/qr/{qr:slug}/preview', [QrController::class, 'previewSvg'])->name('.qr.preview');
        });
    });
});

// Account settings (Breeze profile controller, kept under /account so it doesn't clash)
Route::middleware('auth')->group(function () {
    Route::get('/account',    [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/account',  [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/account', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Auth routes (login, register, etc.)
require __DIR__.'/auth.php';

// Public QR scan — tracks scan and redirects to the restaurant menu
Route::get('/qr/{qr:slug}', [QrController::class, 'scan'])->name('qr.scan');

// Public menu — catch-all slug route, must be LAST so named routes above win
Route::get('/{restaurant:slug}', function (\App\Models\Restaurant $restaurant) {
    abort_unless($restaurant->is_active, 404);

    $restaurant->load([
        'categories' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
        'categories.menuItems' => fn ($q) => $q->orderBy('sort_order'),
    ]);

    $rating = [
        'avg'   => round((float) $restaurant->reviews()->where('is_approved', true)->avg('rating'), 1),
        'count' => $restaurant->reviews()->where('is_approved', true)->count(),
    ];

    $theme = in_array($restaurant->theme, ['classic', 'modern', 'minimal'], true)
        ? $restaurant->theme
        : 'modern';

    return view("public.themes.{$theme}", compact('restaurant', 'rating'));
})->name('menu.show');
