<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Ruta placeholder para login 
Route::get('/login', function () {
    return response()->json(['error' => 'Use /api/login'], 401);
})->name('login');

// Ruta placeholder para registro 
Route::get('/register', function () {
    return response()->json(['error' => 'Use /api/register'], 401);
})->name('register');

