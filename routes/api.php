<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use \App\Http\Controllers\DeviceController;
use \App\Http\Controllers\Auth\OtpController;
use \App\Http\Controllers\UserController;
use \App\Http\Controllers\SalonController;
use \App\Http\Controllers\SearchController;
use \App\Http\Controllers\FollowController;
use \App\Http\Controllers\BookingController;
use \App\Http\Controllers\Auth\RegisterController;
use \App\Http\Controllers\HairstyleController;
use \App\Http\Controllers\SalonStatsController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
// Auth & Device routes (MVP-1)
Route::prefix('devices')->group(function () {
    Route::post('/register', [DeviceController::class, 'register']);
});

Route::prefix('auth')->group(function () {
    Route::post('/otp/send', [OtpController::class, 'send']); // public
    Route::post('/otp/verify', [OtpController::class, 'verify'])->middleware('auth:sanctum');
    Route::post('/logout', [OtpController::class, 'logout'])->middleware('auth:sanctum');
    Route::get('/me', [UserController::class, 'me'])->middleware('auth:sanctum');
});

// User profile
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/users/me', [UserController::class, 'showMe']);
    Route::put('/users/me', [UserController::class, 'update']);
});

// Salons (basic CRUD)
Route::prefix('salons')->group(function () {
    Route::get('/', [SalonController::class, 'index']);
    // Mes salons (propriétaire ou manager)
    Route::get('/mine', [SalonController::class, 'mine'])->middleware('auth:sanctum');
    Route::get('/{id}', [SalonController::class, 'show'])->whereNumber('id');
    Route::post('/', [SalonController::class, 'store'])->middleware('auth:sanctum');
    Route::put('/{id}', [SalonController::class, 'update'])->middleware('auth:sanctum')->whereNumber('id');
    // Upload média salon
    Route::post('/{id}/media/photo', [SalonController::class, 'uploadPhoto'])->middleware('auth:sanctum')->whereNumber('id');
    Route::post('/{id}/media/video', [SalonController::class, 'uploadVideo'])->middleware('auth:sanctum')->whereNumber('id');
});

// Search (MVP-2)
Route::get('/search/salons', [SearchController::class, 'salons']);

// Follows (MVP-2)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/salons/{id}/follow', [FollowController::class, 'follow']);
    Route::delete('/salons/{id}/follow', [FollowController::class, 'unfollow']);
    Route::get('/me/follows', [FollowController::class, 'myFollows']);
});
Route::get('/salons/{id}/followers', [FollowController::class, 'salonFollowers']);

// Bookings & Availability (MVP-3)
Route::get('/salons/{id}/availability', [BookingController::class, 'availability']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/salons/{id}/bookings', [BookingController::class, 'createBooking']);
    Route::get('/me/bookings', [BookingController::class, 'myBookings']);
    Route::patch('/bookings/{id}/cancel', [BookingController::class, 'cancel']);
    Route::patch('/bookings/{id}/confirm', [BookingController::class, 'confirm']); // propriétaire salon
});

Route::post('/auth/register', [RegisterController::class, 'register']);

// Hairstyles (catalogue du salon)
// Public: liste
Route::get('/salons/{id}/hairstyles', [HairstyleController::class, 'index']);

// Owner/Managers: CRUD
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/salons/{id}/hairstyles', [HairstyleController::class, 'store']);
    Route::put('/salons/{id}/hairstyles/{hid}', [HairstyleController::class, 'update']);
    Route::delete('/salons/{id}/hairstyles/{hid}', [HairstyleController::class, 'destroy']);
    // Upload média coiffure
    Route::post('/salons/{id}/hairstyles/{hid}/media/photo', [HairstyleController::class, 'uploadPhoto']);
    Route::post('/salons/{id}/hairstyles/{hid}/media/video', [HairstyleController::class, 'uploadVideo']);

    // Pricing déjà existant: PUT /salons/{id}/pricing
    // Bookings list déjà existant: GET /salons/{id}/bookings
});

// Stats
Route::get('/salons/{id}/stats', [SalonStatsController::class, 'public']); // public aggregates
Route::get('/salons/{id}/stats/private', [SalonStatsController::class, 'private'])->middleware('auth:sanctum'); // owner/managers