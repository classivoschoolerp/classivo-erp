<?php

use Classivo\Core\Http\Middleware\ResolveTenantContext;
use Classivo\OnlineExams\Http\Controllers\OnlineExamPaperController;
use Illuminate\Support\Facades\Route;

// Printable question paper and answer key (PDF). Authenticated and permission-gated in the
// controller. `?download=1` downloads, otherwise the PDF streams inline for printing.
Route::middleware(array_merge(['web', 'auth', ResolveTenantContext::class], (array) config('classivo-online-exams.route_middleware', [])))
    ->prefix(config('classivo-online-exams.route_prefix', 'online-exams'))
    ->name('classivo-online-exams.')
    ->group(function (): void {
        Route::get('/{onlineExam}/question-paper', [OnlineExamPaperController::class, 'questionPaper'])->whereNumber('onlineExam')->name('question-paper');
        Route::get('/{onlineExam}/answer-key', [OnlineExamPaperController::class, 'answerKey'])->whereNumber('onlineExam')->name('answer-key');
    });
