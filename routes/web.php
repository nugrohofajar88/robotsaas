<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\Oauth\MetaOAuthController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

// Tamu: registrasi & login.
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

// Terautentikasi + tenant aktif ter-resolve.
Route::middleware(['auth', 'tenant'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Channels (onboarding)
    Route::get('/channels', [ChannelController::class, 'index'])->name('channels');
    Route::delete('/channels/{connection}', [ChannelController::class, 'destroy'])->name('channels.destroy');

    // OAuth Meta (FB/IG posting)
    Route::get('/oauth/meta/redirect', [MetaOAuthController::class, 'redirect'])->name('oauth.meta.redirect');
    Route::get('/oauth/meta/callback', [MetaOAuthController::class, 'callback'])->name('oauth.meta.callback');

    // Inbox WhatsApp
    Route::get('/inbox', [InboxController::class, 'index'])->name('inbox');
    Route::get('/inbox/{conversation}', [InboxController::class, 'show'])->name('inbox.show');
    Route::post('/inbox/{conversation}/reply', [InboxController::class, 'reply'])->name('inbox.reply');
    Route::post('/inbox/{conversation}/toggle-ai', [InboxController::class, 'toggleAi'])->name('inbox.toggle-ai');

    // Pengaturan brand/persona
    Route::get('/settings', [SettingController::class, 'edit'])->name('settings');
    Route::put('/settings', [SettingController::class, 'update']);

    // Compose / posting
    Route::get('/compose', [PostController::class, 'index'])->name('compose');
    Route::post('/compose/generate', [PostController::class, 'generate'])->name('compose.generate');
    Route::post('/compose/image', [PostController::class, 'generateImage'])->name('compose.image');
    Route::post('/compose/upload', [PostController::class, 'uploadImage'])->name('compose.upload');
    Route::post('/compose', [PostController::class, 'store']);
});

// Area developer/platform (lintas tenant) — bukan middleware 'tenant'.
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'tenants'])->name('tenants');
    Route::get('/tenants/{tenant}', [AdminController::class, 'tenant'])->name('tenant');
    Route::post('/tenants/{tenant}/whatsapp', [AdminController::class, 'storeWhatsapp'])->name('tenant.whatsapp');
    Route::delete('/connections/{connection}', [AdminController::class, 'destroyConnection'])->name('connection.destroy');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')->name('logout');
