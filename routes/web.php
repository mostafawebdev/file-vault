<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\PublicDeliveryController;
use App\Http\Controllers\PublicUploadController;
use App\Http\Controllers\UploadRequestController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:6,1');
});

Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

// Public side: the signature on the URL is the credential.
Route::middleware('signed')->group(function () {
    Route::get('/d/{delivery}', [PublicDeliveryController::class, 'show'])->name('public.delivery.show');
    Route::post('/d/{delivery}/unlock', [PublicDeliveryController::class, 'unlock'])->name('public.delivery.unlock');
    Route::get('/d/{delivery}/files/{file}', [PublicDeliveryController::class, 'download'])->name('public.delivery.download');
    Route::get('/u/{uploadRequest}', [PublicUploadController::class, 'show'])->name('public.upload.show');
    Route::post('/u/{uploadRequest}', [PublicUploadController::class, 'store'])->name('public.upload.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', [DeliveryController::class, 'index'])->name('deliveries.index');
    Route::get('/deliveries/create', [DeliveryController::class, 'create'])->name('deliveries.create');
    Route::post('/deliveries', [DeliveryController::class, 'store'])->name('deliveries.store');
    Route::get('/deliveries/{delivery}', [DeliveryController::class, 'show'])->name('deliveries.show');
    Route::post('/deliveries/{delivery}/files', [DeliveryController::class, 'addFile'])->name('deliveries.files.store');
    Route::delete('/deliveries/{delivery}/files/{file}', [DeliveryController::class, 'destroyFile'])->name('deliveries.files.destroy');
    Route::post('/deliveries/{delivery}/revoke', [DeliveryController::class, 'revoke'])->name('deliveries.revoke');
    Route::post('/deliveries/{delivery}/restore', [DeliveryController::class, 'restore'])->name('deliveries.restore');
    Route::delete('/deliveries/{delivery}', [DeliveryController::class, 'destroy'])->name('deliveries.destroy');
    Route::get('/deliveries/{delivery}/files/{file}', [DeliveryController::class, 'download'])->name('deliveries.files.download');

    Route::get('/upload-requests', [UploadRequestController::class, 'index'])->name('uploads.index');
    Route::post('/upload-requests', [UploadRequestController::class, 'store'])->name('uploads.store');
    Route::get('/upload-requests/{uploadRequest}', [UploadRequestController::class, 'show'])->name('uploads.show');
    Route::post('/upload-requests/{uploadRequest}/revoke', [UploadRequestController::class, 'revoke'])->name('uploads.revoke');
    Route::get('/client-uploads/{upload}', [UploadRequestController::class, 'download'])->name('uploads.download');
});
