<?php

use Classivo\Transport\Http\Controllers\GpsIngestController;
use Illuminate\Support\Facades\Route;

Route::post('/gps', GpsIngestController::class)->name('transport.gps.ingest');
