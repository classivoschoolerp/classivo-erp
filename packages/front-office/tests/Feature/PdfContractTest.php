<?php

namespace Classivo\FrontOffice\Tests\Feature;

use Classivo\FrontOffice\Models\Visitor;
use Classivo\FrontOffice\Support\FrontOfficePermissions;
use Classivo\FrontOffice\Tests\TestCase;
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
    public function test_hindi_visitor_pass_goes_through_the_pdf_manager(): void
    {
        $this->foundation();
        $visitor = Visitor::create(['name' => 'Guest']);
        $this->userWith([FrontOfficePermissions::VISITOR_PRINT]);

        $spy = new SpyPdf;
        $this->app->instance(Contract::class, $spy);
        app()->setLocale('hi');
        $response = $this->get(route('classivo-front-office.print.visitor', $visitor));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertSame('%PDF-spy', $response->getContent());
        $this->assertCount(1, $spy->calls);
        $this->assertSame('hi', $spy->calls[0][2]);
    }
}
