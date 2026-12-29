<?php

namespace Classivo\OnlineExams\Tests\Feature;

use Classivo\OnlineExams\Tests\Support\User;
use Classivo\OnlineExams\Tests\TestCase;
use Classivo\Pdf\PdfRenderer;
use Classivo\Pdf\PdfRenderer as Contract;

final class SpyPdf implements PdfRenderer
{
    public array $calls = [];

    public function render(string $html, array $options = []): string
    {
        $this->calls[] = [$html, $options, app()->getLocale()];

        return '%PDF-spy';
    }
}

class PdfContractTest extends TestCase
{
    public function test_hindi_question_paper_goes_through_the_pdf_manager(): void
    {
        $this->setUpSchool();
        $q = $this->question('mcq_single', [['Right', true], ['Wrong', false]]);
        $exam = $this->makeExam([$q], ['title' => 'Paper']);
        $this->actingAs($this->grant(User::create(['name' => 'Teacher']), 'online_exam.manage_exams'));

        $spy = new SpyPdf;
        $this->app->instance(Contract::class, $spy);
        app()->setLocale('hi');
        $response = $this->get(route('classivo-online-exams.question-paper', $exam));

        $response->assertOk();
        $this->assertSame('%PDF-spy', $response->getContent());
        $this->assertCount(1, $spy->calls);
        $this->assertSame('hi', $spy->calls[0][2]);
    }
}
