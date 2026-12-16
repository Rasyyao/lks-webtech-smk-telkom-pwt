<?php

use App\Http\Controllers\PublicModuleFileController;
use App\Livewire\HomePage;
use Illuminate\Support\Facades\Route;

Route::get('/', HomePage::class)->name('home');

Route::get('/modules/{module}/files/{file}', PublicModuleFileController::class)
    ->name('modules.files.download');
