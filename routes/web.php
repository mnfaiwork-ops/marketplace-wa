<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\SiteController;
use App\Http\Middleware\TrackSource;
use Illuminate\Support\Facades\Route;

Route::middleware(TrackSource::class)->group(function () {
    Route::get('/', [SiteController::class, 'home'])->name('home');
    Route::get('/paket', [SiteController::class, 'bundles'])->name('bundles');
    Route::get('/paket/{slug}', [SiteController::class, 'bundle'])->name('bundle');
    Route::get('/produk/{slug}', [SiteController::class, 'product'])->name('product');
    Route::get('/cara-pakai', [SiteController::class, 'routine'])->name('routine');
    Route::get('/cara-pakai/{slug}', [SiteController::class, 'guide'])->name('guide');
    Route::get('/promo', [SiteController::class, 'promos'])->name('promos');
    Route::get('/promo/{slug}', [SiteController::class, 'promo'])->name('promo');
    Route::get('/pilih', [SiteController::class, 'skin'])->name('skin');
    Route::get('/cek-kulit', [SiteController::class, 'skinCheck'])->name('skin_check');
    Route::get('/cek-kulit/hasil/{check}', [SiteController::class, 'skinCheckResult'])->name('skin_check.result');
    Route::get('/pesan/{slug}', [SiteController::class, 'order'])->name('order');
});
Route::post('/cek-kulit', [SiteController::class, 'skinCheckSubmit'])->middleware('throttle:20,1,quiz')->name('skin_check.submit');
Route::get('/wa', [SiteController::class, 'wa'])->middleware('throttle:30,1,wa')->name('wa');
Route::post('/t', [SiteController::class, 'track'])->middleware('throttle:60,1,beacon')->name('track');

Route::prefix('admin')->group(function () {
    Route::get('/login', [AdminController::class, 'loginForm'])->middleware('guest')->name('login');
    Route::post('/login', [AdminController::class, 'login'])->middleware(['guest', 'throttle:5,1,login']);
    Route::middleware(['auth', 'cache.headers:no_store;private'])->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('admin');
        Route::get('/{page}', [AdminController::class, 'index'])->whereIn('page', ['analitik', 'paket', 'panduan', 'promo', 'cs', 'tampilan', 'api'])->name('admin.page');
        Route::post('/logout', [AdminController::class, 'logout'])->name('logout');
        Route::post('/cek-kulit', [AdminController::class, 'skinCheck'])->name('admin.skin_check');
        Route::get('/panduan/{bundle}', [AdminController::class, 'guideEdit'])->name('admin.guide');
        Route::post('/panduan/{bundle}', [AdminController::class, 'guideSave'])->name('admin.guide.save');
        Route::post('/panduan/{bundle}/tampil', [AdminController::class, 'guideToggle'])->name('admin.guide.toggle');
        Route::post('/chat-kucing', [AdminController::class, 'chatCat'])->name('admin.chat_cat');
        Route::post('/home-panduan', [AdminController::class, 'homeGuide'])->name('admin.home_guide');
        Route::post('/home-paket', [AdminController::class, 'homeBundles'])->name('admin.home_bundles');
        Route::post('/paket/{bundle}', [AdminController::class, 'bundle'])->name('admin.bundle');
        Route::post('/paket/{bundle}/{field}', [AdminController::class, 'toggle'])->name('admin.toggle');
        Route::post('/promo/{promo}', [AdminController::class, 'promo'])->name('admin.promo');
        Route::post('/cs', [AdminController::class, 'agent'])->name('admin.agent');
        Route::post('/cs/{agent}', [AdminController::class, 'agentToggle'])->name('admin.agent.toggle');
        Route::post('/api/token', [AdminController::class, 'tokenCreate'])->name('admin.token');
        Route::post('/api/token/{token}/cabut', [AdminController::class, 'tokenRevoke'])->name('admin.token.revoke');
    });
});
