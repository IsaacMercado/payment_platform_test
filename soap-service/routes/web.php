<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SoapController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'soap-service',
        'timestamp' => now()->toIso8601String(),
    ]);
});

// SOAP Wallet Service routes
Route::get('/soap', [SoapController::class, 'wsdl'])->name('soap.wsdl');
Route::post('/soap', [SoapController::class, 'handle'])->name('soap.handle');
