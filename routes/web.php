<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
});

  Auth::routes(['register' => false]);

    Route::any('{any?}', [HomeController::class, 'index'])->where('any', '.*')->name('home');
