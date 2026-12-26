<?php

namespace Classivo\FrontOffice\Http\Controllers;

use Classivo\Core\Models\School;
use Classivo\FrontOffice\Models\GatePass;
use Classivo\FrontOffice\Models\Visitor;
use Classivo\FrontOffice\Support\FrontOfficePermissions;
use Classivo\Pdf\PdfRenderer;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

/**
 * PDF prints for the reception desk: the visitor pass and the student gate pass.
 * Authenticated routes; each print needs its own permission.
 *
 * Records are looked up by hand with an explicit school filter: implicit route
 * binding runs before ResolveTenantContext, while the tenant scopes are still off.
 */
class PrintController extends Controller
{
    public function visitor(int $visitor): Response
    {
        FrontOfficePermissions::authorize(FrontOfficePermissions::VISITOR_PRINT);

        $visitor = Visitor::query()->where('school_id', current_school_id())->findOrFail($visitor);

        return $this->render('classivo-front-office::pdf.visitor-pass', ['visitor' => $visitor->load('purpose')], 'visitor-pass-'.$visitor->token_no);
    }

    public function gatePass(int $gatePass): Response
    {
        FrontOfficePermissions::authorize(FrontOfficePermissions::GATE_PASS_PRINT);

        $gatePass = GatePass::query()->where('school_id', current_school_id())->findOrFail($gatePass);

        return $this->render('classivo-front-office::pdf.gate-pass', ['pass' => $gatePass->load('student')], 'gate-pass-'.$gatePass->pass_no);
    }

    private function render(string $view, array $data, string $name): Response
    {
        $data['school'] = School::query()->find(current_school_id())?->name;

        $bytes = app(PdfRenderer::class)->render(view($view, $data)->render(), ['paper' => config('classivo-front-office.pdf.paper', 'a5')]);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$name.'.pdf"',
        ]);
    }
}
