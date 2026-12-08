<?php
use App\Http\Controllers\CampusController;
use Illuminate\Support\Facades\Route;
Route::get('/', [CampusController::class, 'index']);
Route::get('/info', [CampusController::class, 'info']);
Route::get('/missions', [CampusController::class, 'missions']);
Route::get('/progress', [CampusController::class, 'progress'])->middleware('throttle:120,1');
Route::post('/progress', [CampusController::class, 'updateProgress'])->middleware('throttle:60,1');
Route::post('/feedback', [CampusController::class, 'feedback'])->middleware('throttle:10,1');
