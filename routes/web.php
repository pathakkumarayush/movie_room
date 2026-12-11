<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Broadcasting\RoomBroadcastAuthController;
use App\Http\Controllers\Web\RoomPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [RoomPageController::class, 'index'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/rooms/create', [RoomPageController::class, 'create'])->name('rooms.create');
    Route::post('/rooms', [RoomPageController::class, 'store'])->name('rooms.store');
});

Route::get('/rooms/{slug}', [RoomPageController::class, 'show'])->name('rooms.show');

Route::post('/broadcasting/auth', [RoomBroadcastAuthController::class, 'authenticate'])
    ->name('broadcasting.auth');
