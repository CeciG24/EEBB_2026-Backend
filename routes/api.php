<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\InscripcionController;
use App\Http\Controllers\TrabajoController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Rutas protegidas
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    
    // Inscripciones
    Route::get('/mi-inscripcion', [InscripcionController::class, 'miInscripcion']);
    Route::post('/mi-inscripcion', [InscripcionController::class, 'actualizarInscripcion']);

    // Trabajos (alumno)
    Route::get('/trabajos', [TrabajoController::class, 'index']);
    Route::post('/trabajos', [TrabajoController::class, 'store']);
    
    // Rutas admin para inscripciones
    Route::prefix('admin/inscripciones')->group(function () {
        Route::get('/estadisticas', [InscripcionController::class, 'estadisticas']);
        Route::get('/', [InscripcionController::class, 'listar']);
        Route::patch('/{id}/estado', [InscripcionController::class, 'cambiarEstado']);
        Route::post('/{id}/validar', [InscripcionController::class, 'validar']);
        Route::post('/{id}/rechazar', [InscripcionController::class, 'rechazar']);
    });

    // Rutas admin para trabajos
    Route::prefix('admin/trabajos')->group(function () {
        Route::get('/', [TrabajoController::class, 'listarAdmin']);
        Route::patch('/{id}/estado', [TrabajoController::class, 'cambiarEstadoAdmin']);
    });
});

