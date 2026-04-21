<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ParserController;
use App\Http\Controllers\TruckController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::post('/parse-whatsapp', [ParserController::class, 'parse']);
Route::post('/trucks/nearby', [TruckController::class, 'nearby']);
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
