<?php

use App\Http\Controllers\CallbackController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\PhoneController;
use App\Http\Controllers\SectorController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/companies');

Route::resource('companies', CompanyController::class)->except(['show']);
Route::resource('sectors', SectorController::class)->except(['show']);

Route::patch('phones/{phone}/toggle', [PhoneController::class, 'toggle'])
    ->name('phones.toggle');

Route::get('callbacks', [CallbackController::class, 'index'])
    ->name('callbacks.index');
Route::post('phones/{phone}/callbacks', [CallbackController::class, 'store'])
    ->name('callbacks.store');
Route::patch('callbacks/{callback}/complete', [CallbackController::class, 'complete'])
    ->name('callbacks.complete');
Route::patch('callbacks/{callback}/remind', [CallbackController::class, 'markReminded'])
    ->name('callbacks.remind');
Route::get('callbacks/upcoming', [CallbackController::class, 'upcoming'])
    ->name('callbacks.upcoming');
Route::get('callbacks/summary', [CallbackController::class, 'summary'])
    ->name('callbacks.summary');
