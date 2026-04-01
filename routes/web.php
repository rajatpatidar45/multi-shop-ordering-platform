<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Auth::routes(['register' => false]);
Route::get('/login', function () {
        return view('auth.login');
    })->name('login');
Route::any('{any?}', [HomeController::class, 'index'])->where('any', '.*')->name('home');
