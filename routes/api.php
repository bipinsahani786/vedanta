<?php

use App\Http\Controllers\Api\KrayaAccountStatusController;
use Illuminate\Support\Facades\Route;

Route::post('/kraya/account-status', KrayaAccountStatusController::class)
    ->name('api.kraya.account-status');
