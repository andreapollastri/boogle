<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Panel\DashboardController;
use App\Http\Controllers\Panel\ExceptionController;
use App\Http\Controllers\Panel\GroupController;
use App\Http\Controllers\Panel\ProfileController;
use App\Http\Controllers\Panel\ProjectController;
use App\Http\Controllers\Panel\SearchController;
use App\Http\Controllers\Panel\UpdateController;
use App\Http\Controllers\Panel\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('api/docs', [HomeController::class, 'apiDocs'])->name('api.docs');

// Auth
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store']);
    Route::get('forgot-password', [PasswordController::class, 'requestForm'])->name('password.request');
    Route::post('forgot-password', [PasswordController::class, 'sendResetLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('reset-password/{token}', [PasswordController::class, 'resetForm'])->name('password.reset');
    Route::post('reset-password', [PasswordController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
    Route::get('two-factor-challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
    Route::post('two-factor-challenge', [TwoFactorChallengeController::class, 'store'])->name('two-factor.store');
});

Route::post('logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Panel (authenticated)
Route::middleware(['auth', 'twofactor'])->name('panel.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', SearchController::class)->name('search');

    Route::resource('projects', ProjectController::class);
    Route::get('projects/{project}/installation', [ProjectController::class, 'installation'])
        ->name('projects.installation');
    Route::post('projects/{project}/token', [ProjectController::class, 'regenerateToken'])
        ->name('projects.token');

    Route::prefix('projects/{project}')->name('projects.')->group(function () {
        Route::get('exceptions', [ExceptionController::class, 'index'])->name('exceptions.index');
        Route::get('exceptions/{exception}', [ExceptionController::class, 'show'])->name('exceptions.show');
        Route::patch('exceptions/{exception}/status', [ExceptionController::class, 'markAs'])->name('exceptions.mark');
        Route::patch('exceptions/{exception}/publish', [ExceptionController::class, 'togglePublish'])->name('exceptions.publish');
        Route::post('exceptions/bulk', [ExceptionController::class, 'bulkAction'])->name('exceptions.bulk');
    });

    Route::middleware('admin')->resource('groups', GroupController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::middleware('admin')->prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('create', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('{user}/edit', [UserController::class, 'edit'])->name('edit');
        Route::patch('{user}', [UserController::class, 'update'])->name('update');
        Route::delete('{user}/two-factor', [UserController::class, 'resetTwoFactor'])->name('two-factor.reset');
        Route::delete('{user}', [UserController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('admin')->prefix('updates')->name('updates.')->group(function () {
        Route::get('/', [UpdateController::class, 'index'])->name('index');
        Route::get('status', [UpdateController::class, 'status'])->name('status');
        Route::post('check', [UpdateController::class, 'check'])->name('check');
        Route::post('/', [UpdateController::class, 'update'])->name('update');
        Route::patch('channel', [UpdateController::class, 'channel'])->name('channel');
        Route::patch('automatic', [UpdateController::class, 'automatic'])->name('automatic');
    });

    Route::prefix('profile')->name('profile')->group(function () {
        Route::get('/', [ProfileController::class, 'edit']);
        Route::patch('/', [ProfileController::class, 'update'])->name('.update');
        Route::patch('password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('.password');
        Route::patch('notifications', [ProfileController::class, 'updateNotifications'])->name('.notifications');
        Route::post('two-factor/enable', [ProfileController::class, 'enableTwoFactor'])->name('.two-factor.enable');
        Route::post('two-factor/confirm', [ProfileController::class, 'confirmTwoFactor'])->middleware('throttle:6,1')->name('.two-factor.confirm');
        Route::post('two-factor/recovery-codes', [ProfileController::class, 'regenerateRecoveryCodes'])->middleware('throttle:6,1')->name('.two-factor.recovery-codes');
        Route::delete('two-factor/setup', [ProfileController::class, 'cancelTwoFactorSetup'])->name('.two-factor.cancel');
        Route::delete('two-factor', [ProfileController::class, 'disableTwoFactor'])->middleware('throttle:6,1')->name('.two-factor.disable');
        Route::post('api-tokens', [ProfileController::class, 'createApiToken'])->name('.api-tokens.store');
        Route::delete('api-tokens/{tokenId}', [ProfileController::class, 'revokeApiToken'])->name('.api-tokens.destroy');
    });
});

// Public, read-only share links of single exceptions.
Route::get('e/{hash}', [ExceptionController::class, 'publicView'])->middleware('throttle:60,1')->name('exceptions.public');
