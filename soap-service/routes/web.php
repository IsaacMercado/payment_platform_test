<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SoapController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/soap/wsdl', [SoapController::class, 'wsdl'])->name('soap.wsdl');
Route::post('/soap', [SoapController::class, 'handle'])->name('soap.handle');
