<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessDocumentController;
use App\Http\Controllers\BusinessProfileController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\ContractDocumentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\VendorDirectoryController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\VendorController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect()->route('dashboard')
    : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegistration'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('client')->group(function () {
    Route::get('/business/nib-document', BusinessDocumentController::class)->name('business.nib-document');
    Route::get('/business-profile', [BusinessProfileController::class, 'show'])->name('business.profile');
    Route::get('/business-profile/edit', [BusinessProfileController::class, 'edit'])->name('business.profile.edit');
    Route::put('/business-profile', [BusinessProfileController::class, 'update'])->name('business.profile.update');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/verification', [VerificationController::class, 'show'])->name('verification.show');
    Route::post('/verification', [VerificationController::class, 'submit'])->name('verification.submit');
    Route::get('/settings', [SettingsController::class, 'show'])->name('settings.index');

    Route::get('/vendors', [VendorDirectoryController::class, 'index'])->name('vendors.index');
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');

    Route::get('/contracts', [ContractController::class, 'index'])->name('contracts.index');
    Route::get('/contracts/create', [ContractController::class, 'create'])->name('contracts.create');
    Route::post('/contracts', [ContractController::class, 'store'])->name('contracts.store');
    Route::get('/contracts/{contract}', [ContractController::class, 'show'])->whereNumber('contract')->name('contracts.show');
    Route::get('/contracts/{contract}/edit', [ContractController::class, 'edit'])->whereNumber('contract')->name('contracts.edit');
    Route::put('/contracts/{contract}', [ContractController::class, 'update'])->whereNumber('contract')->name('contracts.update');
    Route::post('/contracts/{contract}/payment', [PaymentController::class, 'checkout'])->whereNumber('contract')->name('contracts.payment.checkout');
    });
});

Route::middleware('auth')->group(function () {
    Route::patch('/contracts/{contract}/status', [ContractController::class, 'updateStatus'])->whereNumber('contract')->name('contracts.status');
    Route::get('/contracts/{contract}/document', [ContractDocumentController::class, 'show'])->whereNumber('contract')->name('contracts.document');
    Route::get('/contracts/{contract}/document/download', [ContractDocumentController::class, 'download'])->whereNumber('contract')->name('contracts.document.download');
    Route::get('/contracts/{contract}/payment', [PaymentController::class, 'show'])->whereNumber('contract')->name('contracts.payment');
    Route::get('/contracts/{contract}/payment/finish', [PaymentController::class, 'finish'])->whereNumber('contract')->name('contracts.payment.finish');
    Route::get('/contracts/{contract}/payment/result', [PaymentController::class, 'result'])->whereNumber('contract')->name('contracts.payment.result');
});

Route::middleware(['auth', 'vendor'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::get('/dashboard', [VendorController::class, 'dashboard'])->name('dashboard');
    Route::get('/contracts', [VendorController::class, 'contracts'])->name('contracts');
    Route::get('/contracts/{contract}', [VendorController::class, 'contractShow'])->whereNumber('contract')->name('contracts.show');
    Route::patch('/contracts/{contract}/status', [VendorController::class, 'updateContractStatus'])->whereNumber('contract')->name('contracts.status');
    Route::get('/payments', [VendorController::class, 'payments'])->name('payments');
    Route::get('/catalog', [VendorController::class, 'catalog'])->name('catalog');
    Route::post('/catalog', [VendorController::class, 'storeProduct'])->name('catalog.store');
    Route::put('/catalog/{product}', [VendorController::class, 'updateProduct'])->whereNumber('product')->name('catalog.update');
    Route::delete('/catalog/{product}', [VendorController::class, 'deleteProduct'])->whereNumber('product')->name('catalog.delete');
    Route::get('/settings', [VendorController::class, 'settings'])->name('settings');
    Route::put('/settings', [VendorController::class, 'updateSettings'])->name('settings.update');
});

Route::post('/payments/midtrans/notification', [PaymentController::class, 'notification'])
    ->name('payments.midtrans.notification');
