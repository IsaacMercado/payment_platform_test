<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SoapController;

Route::get('/', function () {
    return view('welcome');
});

// SOAP Wallet Service routes
Route::get('/soap/wallet', [SoapController::class, 'wsdl'])->name('soap.wsdl');
Route::post('/soap/wallet', [SoapController::class, 'handle'])->name('soap.handle');
