<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Auth::routes(['register' => false]);
Route::get('/login', function () {
        return view('auth.login');
    })->name('login');
   Route::middleware(['auth','XssSanitizer'])->group(function () {

        Route::group(['prefix' => 'admin'], function() {
            Route::get('/', function(){
                return redirect()->route('dashboard.index');
            });
        Route::post('/feedback', [AdminController::class, 'feedbackStoreAction'])->name('admin.feedback.monday');
        Route::get('/',[DashboardController::class,'indexAction'])->name('dashboard.index');
           
        // ****************** Admin User routes *****************************
        Route::group(['prefix'=>'auth-user'],function(){
            Route::get('/',[AdminController::class,'indexAction'])->name('auth-user.index');
            Route::post('/store',[AdminController::class,'storeAction'])->name('auth-user.store');
            Route::post('/update',[AdminController::class,'updateAction'])->name('auth-user.update');
            Route::delete('/{id}/delete',[AdminController::class,'deleteAction'])->name('auth-user.delete');
        });

        Route::prefix('shop')->group(function () {
            Route::get('/', [ShopController::class, 'index'])->name('shop.index');
            Route::get('/create', [ShopController::class, 'create'])->name('shop.create')->can('create', \App\Models\Shop::class);
            Route::post('/store', [ShopController::class, 'store'])->name('shop.store')->can('create', \App\Models\Shop::class);
            Route::get('/{shop}/edit', [ShopController::class, 'edit'])->name('shop.edit');
            Route::post('/{shop}/update', [ShopController::class, 'update'])->name('shop.update');
            Route::delete('/{shop}/delete', [ShopController::class, 'destroy'])->name('shop.destroy')->can('delete', 'shop');
        });
           
        });
    });

Route::any('{any?}', [HomeController::class, 'index'])->where('any', '.*')->name('home');
