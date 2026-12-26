<?php

namespace Classivo\FrontOffice\Http\Controllers;

use Classivo\Core\Models\Branch;
use Classivo\FrontOffice\Models\ContactEnquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

/**
 * The public contact form. Submissions land in the school's contact inbox
 * (ContactEnquiry), worked from the Front Office panel.
 *
 * `website` is a hidden honeypot field: a filled value is dropped silently with the
 * same success response a real submission gets, so a bot learns nothing.
 */
class ContactController extends Controller
{
    public const HONEYPOT_FIELD = 'website';

    public function form(): View
    {
        return view('classivo-front-office::contact');
    }

    public function store(Request $request): RedirectResponse
    {
        if (trim((string) $request->input(self::HONEYPOT_FIELD, '')) !== '') {
            return $this->thanks();
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:60'],
            'subject' => ['nullable', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        ContactEnquiry::create($data + [
            'school_id' => current_school_id(),
            'branch_id' => current_branch_id() ?? Branch::query()->withoutGlobalScopes()
                ->where('school_id', current_school_id())->orderByDesc('is_default')->orderBy('id')->value('id'),
            'status' => 'new',
        ]);

        return $this->thanks();
    }

    private function thanks(): RedirectResponse
    {
        return redirect()
            ->route('classivo-front-office.contact')
            ->with('status', __('classivo-front-office::front-office.public.contact.thanks'));
    }
}
