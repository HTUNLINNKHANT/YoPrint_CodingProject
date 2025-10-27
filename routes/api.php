<?php

use App\Http\Controllers\Api\UploadController;
use Illuminate\Support\Facades\Route;

// Upload API endpoints
Route::get('/uploads', [UploadController::class, 'index']);
Route::get('/uploads/{upload}', [UploadController::class, 'show']);
Route::get('/uploads/{upload}/status', [UploadController::class, 'status']);

// Product API endpoints
Route::get('/products', [UploadController::class, 'products']);
Route::get('/products/search', [UploadController::class, 'searchByUniqueKey']);
Route::get('/products/{product}', [UploadController::class, 'product']);
