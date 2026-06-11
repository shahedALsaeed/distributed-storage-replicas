<?php

use App\Http\Controllers\KeyValueController;
use Illuminate\Support\Facades\Route;

// مسار لحفظ المفتاح والقيمة
Route::post('/set', [KeyValueController::class, 'set']);

// مسار لاسترجاع القيمة بواسطة المفتاح
Route::get('/get/{key}', [KeyValueController::class, 'get']);
Route::get('/cluster-status', [KeyValueController::class, 'clusterStatus']);