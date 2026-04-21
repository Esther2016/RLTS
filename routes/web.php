<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\BookingController;

use App\Http\Controllers\ThrottleController;

// HOME ROUTE
Route::get('/', [ThrottleController::class, 'landing']);

// LOGIN
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle.custom:auth_endpoints');

// CONTACT
Route::post('/contact', [ContactController::class, 'send'])
    ->middleware('throttle.custom:default');

// BOOKING
Route::post('/booking', [BookingController::class, 'store'])
    ->middleware('throttle.custom:default');