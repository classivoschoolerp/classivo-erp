<?php

namespace Classivo\OnlineExams\Http\Controllers;

use Classivo\Core\Models\Branch;
use Classivo\Core\Models\School;
use Classivo\Core\Tenancy\Scopes\SessionScope;
use Classivo\OnlineExams\Models\OnlineExam;
use Classivo\OnlineExams\Support\Authorize;
use Classivo\Pdf\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\Response;

/** Question paper and answer key PDFs built from an exam's attached questions. */
class OnlineExamPaperController extends Controller
{
    public function questionPaper(Request $request, int $onlineExam): Response
    {
        return $this->render($request, $onlineExam, withAnswers: false);
    }

    public function answerKey(Request $request, int $onlineExam): Response
    {
        return $this->render($request, $onlineExam, withAnswers: true);
    }

    private function render(Request $request, int $id, bool $withAnswers): Response
    {
        abort_unless(Authorize::can('manage_exams'), 403);

        // Looked up by hand with an explicit school filter: implicit route binding
        // runs before the tenant context is resolved, while the scopes are still off.
        $onlineExam = OnlineExam::query()
            ->withoutGlobalScope(SessionScope::class)
            ->where('school_id', current_school_id())
            ->findOrFail($id);

        $bytes = app(PdfRenderer::class)->render(view('classivo-online-exams::pdf.question-paper', [
            'exam' => $onlineExam,
            'questions' => $onlineExam->questions()->with('options')->get(),
            'withAnswers' => $withAnswers,
            'school' => School::find($onlineExam->school_id),
            'branch' => Branch::withoutGlobalScopes()->find($onlineExam->branch_id),
        ])->render(), ['paper' => 'a4']);

        $filename = ($withAnswers ? 'Answer-Key-' : 'Question-Paper-').$onlineExam->id.'.pdf';

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($request->boolean('download') ? 'attachment' : 'inline').'; filename="'.$filename.'"',
        ]);
    }
}
