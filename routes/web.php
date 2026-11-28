<?php

declare(strict_types=1);

use App\Http\Controllers\ContactController;
use App\Http\Controllers\CvDownloadController;
use App\Http\Controllers\PortfolioController;
use Illuminate\Support\Facades\Route;

Route::get('/', PortfolioController::class)->name('home');

Route::permanentRedirect('/cv', '/cv/download')->name('cv');

Route::get('/cv/download', CvDownloadController::class)
    ->middleware('throttle:cv-download')
    ->name('cv.download');

Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:contact-flood')
    ->name('contact.store');
