<?php

use App\Http\Controllers\DocumentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('upload');

Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');

Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');

Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])
    ->whereNumber('document')
    ->name('documents.destroy');
