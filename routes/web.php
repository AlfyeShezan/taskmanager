<?php

use Illuminate\Support\Facades\Route;

// All routes serve the SPA
Route::get('/{any}', function () {
    return view('app');
})->where('any', '.*');
