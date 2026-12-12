<?php

use App\Http\Controllers\Api\RepairOrderController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:admin,employee'])
    ->prefix('repair-orders')
    ->group(function () {
        Route::get('/', [RepairOrderController::class, 'index']);
        Route::get('/{id}', [RepairOrderController::class, 'show'])
            ->whereNumber('id');
    });
