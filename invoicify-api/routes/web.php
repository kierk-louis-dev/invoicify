<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    try {
        DB::select('SELECT 1');
        return response()->json(['status' => 'ok', 'db' => 'ok'], 200);
    } catch (\Throwable $e) {
        return response()->json(['status' => 'error', 'db' => 'down'], 503);
    }
});

// Everything that is not the API or a health route gets the React app.
Route::get('/{any?}', function () {
    $spa = public_path('spa.html');
    abort_unless(file_exists($spa), 404);
    return response()->file($spa);
})->where('any', '^(?!api(/|$)|health$|up$).*$');