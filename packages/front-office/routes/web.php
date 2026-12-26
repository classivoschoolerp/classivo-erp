<?php

use Classivo\FrontOffice\Http\Controllers\AdmissionController;
use Classivo\FrontOffice\Http\Controllers\AttachmentController;
use Classivo\FrontOffice\Http\Controllers\ContactController;
use Classivo\FrontOffice\Http\Controllers\InvitationController;
use Classivo\FrontOffice\Http\Controllers\PrintController;
use Illuminate\Support\Facades\Route;

$config = config('classivo-front-office.public');
$throttle = $config['throttle'];

Route::middleware($config['middleware'])
    ->prefix($config['prefix'])
    ->name('classivo-front-office.')
    ->group(function () use ($throttle) {
        Route::get('/admission', [AdmissionController::class, 'form'])->name('admission');
        Route::post('/admission', [AdmissionController::class, 'apply'])
            ->middleware('throttle:'.$throttle['apply'])->name('admission.apply');
        Route::match(['get', 'post'], '/admission/status', [AdmissionController::class, 'status'])
            ->middleware('throttle:'.$throttle['status'])->name('admission.status');

        Route::get('/contact-us', [ContactController::class, 'form'])->name('contact');
        Route::post('/contact-us', [ContactController::class, 'store'])
            ->middleware('throttle:'.$throttle['contact'])->name('contact.store');

        Route::get('/invitation/{token}', [InvitationController::class, 'show'])->name('invitation');
        Route::post('/invitation/{token}', [InvitationController::class, 'rsvp'])
            ->middleware('throttle:'.$throttle['rsvp'])->name('invitation.rsvp');
    });

Route::middleware(config('classivo-front-office.pdf.middleware'))
    ->prefix('front-office/print')
    ->name('classivo-front-office.print.')
    ->group(function () {
        Route::get('/visitors/{visitor}', [PrintController::class, 'visitor'])->whereNumber('visitor')->name('visitor');
        Route::get('/gate-passes/{gatePass}', [PrintController::class, 'gatePass'])->whereNumber('gatePass')->name('gate_pass');
    });

Route::middleware(config('classivo-front-office.pdf.middleware'))
    ->prefix('front-office/files')
    ->name('classivo-front-office.')
    ->group(function () {
        Route::get('/{type}/{id}', AttachmentController::class)
            ->whereIn('type', ['enquiry', 'postal', 'visitor-photo', 'visitor-id'])
            ->whereNumber('id')
            ->name('attachment');
    });
