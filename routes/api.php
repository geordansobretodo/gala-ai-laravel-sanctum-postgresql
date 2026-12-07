<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PlannerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SavedPlaceController;
use Illuminate\Support\Facades\Route;

// Public Auth Routes (rate-limited)
Route::middleware('throttle:auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/auth/google', [GoogleAuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);
});

// Public Dynamic Home Assets & Planner Options
Route::get('/trending-places', [HomeController::class, 'trendingPlaces']);
Route::get('/carousel-slides', [HomeController::class, 'carouselSlides']);
Route::get('/planner/options', [PlannerController::class, 'options']);
Route::get('/planner/catalog', [PlannerController::class, 'catalog']);

// Protected Sanctum Routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // AI Trip Planner & Recommendations (rate-limited)
    Route::middleware('throttle:planner-ai')->group(function () {
        Route::post('/planner/itinerary', [PlannerController::class, 'itinerary']);
        Route::post('/planner/recommendations', [PlannerController::class, 'recommendations']);
    });

    // Saved Calendar Places
    Route::get('/places', [SavedPlaceController::class, 'index']);
    Route::post('/places', [SavedPlaceController::class, 'store']);
    Route::delete('/places/{savedPlace}', [SavedPlaceController::class, 'destroy']);

    // Profile Management
    Route::put('/profile', [ProfileController::class, 'updateAccount']);
    Route::put('/profile/password', [ProfileController::class, 'updatePassword']);
    Route::post('/profile/avatar', [ProfileController::class, 'uploadAvatar']);

    // Travel Preferences Onboarding & Management
    Route::get('/preferences', [ProfileController::class, 'preferences']);
    Route::put('/preferences', [ProfileController::class, 'updatePreferences']);
    Route::post('/preferences/skip', [ProfileController::class, 'skipPreferences']);
});