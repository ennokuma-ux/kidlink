<?php

use App\Http\Middleware\EnsureParentHasSetPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Returns the profile only after any required parent password change.
Route::middleware(['auth:sanctum', EnsureParentHasSetPassword::class])->get('/user', function (Request $request) {
    return $request->user();
});
