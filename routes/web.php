<?php

use App\Http\Controllers\CheckInvoiceController;
use App\Http\Controllers\CreateInvoiceController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::controller(CreateInvoiceController::class)->group(function () {
    Route::get('/erstellen', 'show')->name('create');
    Route::post('/erstellen', 'calculate')->name('create.calculate');
    Route::post('/erstellen/xrechnung', 'downloadXRechnung')->name('create.xrechnung');
    Route::post('/erstellen/zugferd', 'downloadZugferd')->name('create.zugferd');
});

Route::controller(CheckInvoiceController::class)->group(function () {
    Route::get('/pruefen', 'show')->name('check');
    Route::post('/pruefen', 'upload')->name('check.upload');
    Route::post('/pruefen/beispiel/{sample}', 'sample')->name('check.sample');
});
