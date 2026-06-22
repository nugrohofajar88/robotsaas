<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\Oauth\MetaOAuthController;
use App\Http\Controllers\PipelineController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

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
    Route::post('/channels/whatsapp-request', [ChannelController::class, 'requestWhatsapp'])->name('channels.wa-request');
    Route::delete('/channels/{connection}', [ChannelController::class, 'destroy'])->name('channels.destroy');

    // OAuth Meta (FB/IG posting)
    Route::get('/oauth/meta/redirect', [MetaOAuthController::class, 'redirect'])->name('oauth.meta.redirect');
    Route::get('/oauth/meta/callback', [MetaOAuthController::class, 'callback'])->name('oauth.meta.callback');

    // Inbox WhatsApp
    Route::get('/inbox', [InboxController::class, 'index'])->name('inbox');
    Route::get('/inbox/{conversation}', [InboxController::class, 'show'])->name('inbox.show');
    Route::post('/inbox/{conversation}/reply', [InboxController::class, 'reply'])->name('inbox.reply');
    Route::post('/inbox/{conversation}/toggle-ai', [InboxController::class, 'toggleAi'])->name('inbox.toggle-ai');
    Route::post('/inbox/toggle-pause', [InboxController::class, 'togglePause'])->name('inbox.toggle-pause');

    // Pipeline / CRM stages
    Route::get('/pipeline', [PipelineController::class, 'index'])->name('pipeline');
    Route::post('/inbox/{conversation}/stage', [PipelineController::class, 'updateStage'])->name('inbox.stage');

    // Produk & kategori (per tenant)
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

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
