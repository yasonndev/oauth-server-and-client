<?php

Route::post('/oauth/token', [App\Http\Controllers\OAuthController::class, 'token']);
Route::get('/oauth/userinfo', [App\Http\Controllers\OAuthController::class, 'userinfo'])
    ->middleware('auth:api');