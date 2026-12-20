<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\UserCollectionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| FlipPlay REST API Routes - Modul 5
|--------------------------------------------------------------------------
*/

// =========================================================================
// 1. AUTENTIKASI (/api/auth/*)
// =========================================================================
Route::prefix('auth')->group(function () {
    // Public Auth Routes
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    // Protected Auth Routes (Wajib membawa JWT Bearer Token)
    Route::middleware('auth:api')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

// =========================================================================
// 2. PUBLIC ROUTES (Bisa diakses tanpa login)
// =========================================================================
Route::apiResource('media', MediaController::class)->only(['index', 'show']);

// =========================================================================
// 3. PROTECTED ROUTES (Wajib login: berlaku untuk role 'user' dan 'creator')
// =========================================================================
Route::middleware('auth:api')->group(function () {

    // 3a. Koleksi Pengguna (Custom Action dari Modul 4, kini terlindungi auth:api)
    Route::prefix('users/{user}/collection')->group(function () {
        Route::get('/', [UserCollectionController::class, 'index'])->name('users.collection.index');
        Route::post('/', [UserCollectionController::class, 'store'])->name('users.collection.store');
        Route::delete('/{media}', [UserCollectionController::class, 'destroy'])->name('users.collection.destroy');
    });

    // 3b. CREATOR STUDIO (Hanya untuk role 'creator' -> CRUD konten lengkap)
    // Urutan middleware WAJIB: auth:api terlebih dahulu, baru role:creator
    Route::middleware('role:creator')->prefix('creator')->group(function () {
        Route::apiResource('media', MediaController::class)->names('creator.media');
    });
});