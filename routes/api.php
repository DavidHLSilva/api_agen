<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\EventoController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])
    ->middleware('throttle:6,1');

Route::middleware(['auth:api', 'active.user'])->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/refresh', [AuthController::class, 'refresh']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/catalogos/categorias', [CatalogoController::class, 'categorias']);
    Route::get('/catalogos/colonias', [CatalogoController::class, 'colonias']);

    Route::middleware('role:admin')->group(function () {
        Route::apiResource('usuarios', UserController::class)
            ->parameters(['usuarios' => 'usuario']);
        Route::apiResource('categorias', CategoriaController::class)
            ->parameters(['categorias' => 'categoria']);
    });

    Route::middleware('role:user')->group(function () {
        Route::apiResource('eventos', EventoController::class)
            ->parameters(['eventos' => 'evento']);
    });
});
