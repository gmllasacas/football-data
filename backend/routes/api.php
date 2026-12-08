<?php

use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => ApiResponse::success([
    'service' => config('app.name'),
    'status' => 'ok',
], 'API operativa'));
