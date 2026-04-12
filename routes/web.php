<?php

use Illuminate\Support\Facades\Route;

/*
| Named web routes for framework features (e.g. guest redirect) that expect route('login').
| The product uses API + SPA/mobile clients; this avoids "Route [login] not defined".
*/
Route::get('/login', function () {
    $url = config('app.frontend_url') ?: env('FRONTEND_URL');
    if (is_string($url) && str_starts_with($url, 'http')) {
        return redirect()->away($url);
    }

    return response()->json([
        'message' => 'Unauthenticated. Sign in via the dashboard or mobile app.',
    ], 401);
})->name('login');
