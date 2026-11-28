<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('inicio');
})->name('inicio');

Route::middleware('auth')->group(function () {
    require __DIR__.'/economia.php';
    require __DIR__.'/maquetas.php';
    require __DIR__.'/administracion.php';
});
