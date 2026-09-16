<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PostController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/boom', [PostController::class, 'boomesport']);

Route::get('/prx', [PostController::class, 'prxesport']);

Route::get('/fnatic', [PostController::class, 'fnaticesport']);

Route::get('/fpx', [PostController::class, 'fpxesport']);

Route::get('/', [PostController::class, 'beranda']);
