<?php

use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\LegalPageController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\SubCategoryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['XssSanitizer','resolve.shop'])->group(function () {
    Route::get('/fetch-subcategory',[SubCategoryController::class,'indexAction']);
    Route::post('/order',[OrderController::class,'indexAction']);
    Route::get('/legal-page',[LegalPageController::class,'showAction']);
    Route::post('/create-checkout-session', [PaymentController::class, 'create']);
    Route::post('/verify-checkout-session', [PaymentController::class, 'verify']);
    Route::post('/cancel-checkout-session', [PaymentController::class, 'cancel']);
});
