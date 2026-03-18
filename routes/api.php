<?php

use App\Http\Controllers\ApplicationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/applications', [ApplicationController::class, 'store']);

// Maršruts datubāzes procedūras izsaukumam
Route::post('/applications/procedure', [ApplicationController::class, 'storeUsingProcedure']);

