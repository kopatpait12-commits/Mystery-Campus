<?php
use App\Http\Controllers\CampusController;
use Illuminate\Support\Facades\Route;
Route::get('/', [CampusController::class, 'index']);
Route::get('/info', [CampusController::class, 'info']);
Route::get('/missions', [CampusController::class, 'missions']);
Route::get('/progress', [CampusController::class, 'progress'])->middleware('throttle:120,1');
Route::post('/progress', [CampusController::class, 'updateProgress'])->middleware('throttle:60,1');
Route::post('/feedback', [CampusController::class, 'feedback'])->middleware('throttle:10,1');

// Mission CRUD: write actions require a private administrator token.
Route::get('/missions/{id}', [CampusController::class, 'showMission'])->whereNumber('id');
Route::post('/missions', [CampusController::class, 'storeMission'])->middleware('throttle:30,1');
Route::match(['put', 'patch'], '/missions/{id}', [CampusController::class, 'updateMission'])->whereNumber('id')->middleware('throttle:30,1');
Route::delete('/missions/{id}', [CampusController::class, 'destroyMission'])->whereNumber('id')->middleware('throttle:30,1');
