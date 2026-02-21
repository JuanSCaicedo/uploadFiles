<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FileUploadController;

Route::get('/', [FileUploadController::class, 'index'])->name('upload.index');
Route::post('/upload', [FileUploadController::class, 'upload'])->name('upload.store');
Route::delete('/delete/{filename}', [FileUploadController::class, 'delete'])->name('upload.delete');
