<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UploadController;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/upload-pdf', [UploadController::class, 'uploadvideo'])->name('upload.video');
