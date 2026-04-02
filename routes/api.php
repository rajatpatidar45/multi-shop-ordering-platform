<?php

use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\LegalPageController;
use App\Http\Controllers\Api\SubCategoryController;
use Illuminate\Support\Facades\Route;

Route::get('/fetch-subcategory',[SubCategoryController::class,'indexAction']);
Route::post('/order',[OrderController::class,'indexAction']);
Route::get('/legal-page',[LegalPageController::class,'showAction']);
