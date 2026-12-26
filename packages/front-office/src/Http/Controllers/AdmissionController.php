<?php

namespace Classivo\FrontOffice\Http\Controllers;

use Classivo\Core\Models\SchoolClass;
use Classivo\FrontOffice\Models\OnlineAdmission;
use Classivo\FrontOffice\Services\OnlineAdmissionService;
use Classivo\FrontOffice\Support\AdmissionAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The public online admission flow: the form, the submit, and a lookup of an
 * application by its number plus the applicant's date of birth or mobile number.
 * Behaviour is driven by `classivo-front-office.admission`.
 *
 * `website` is a hidden honeypot field: a filled value is dropped silently.
 */
class AdmissionController extends Controller
{
    public const HONEYPOT_FIELD = 'website';

    public function form(): View
    {
        $fields = (array) config('classivo-front-office.admission.fields', []);

        return view('classivo-front-office::admission.form', [
            'enabled' => (bool) config('classivo-front-office.admission.enabled'),
            'fields' => $fields,
            'fee' => (float) config('classivo-front-office.admission.application_fee', 0),
            'terms' => config('classivo-front-office.admission.terms'),
            'classes' => in_array('class_id', $fields, true) ? $this->classOptions() : collect(),
        ]);
    }

    public function apply(Request $request, OnlineAdmissionService $service): RedirectResponse
    {
        abort_unless(config('classivo-front-office.admission.enabled'), 403, __('classivo-front-office::front-office.public.admission.closed'));

        if (trim((string) $request->input(self::HONEYPOT_FIELD, '')) !== '') {
            return redirect()
                ->route('classivo-front-office.admission.status')
                ->with('submitted', true)
                ->with('success_message', config('classivo-front-office.admission.success_message'));
        }

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:150'],
            'last_name' => ['nullable', 'string', 'max:150'],
            'gender' => ['nullable', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:60'],
            'class_id' => ['nullable', 'integer', Rule::exists('classes', 'id')
                ->where('school_id', current_school_id())
                ->when(current_session_id(), fn ($rule, $id) => $rule->where('session_id', $id))],
            'guardian_name' => ['nullable', 'string', 'max:150'],
            'guardian_phone' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:1000'],
            'previous_school' => ['nullable', 'string', 'max:255'],
            'terms' => ['accepted'],
        ]);

        unset($data['terms']);

        // Only accept fields the form actually offers.
        $allowed = array_merge(['first_name', 'last_name'], (array) config('classivo-front-office.admission.fields', []));
        $data = array_intersect_key($data, array_flip($allowed));

        $application = $service->apply($data);
        AdmissionAccess::grant($application);

        return redirect()
            ->route('classivo-front-office.admission.status', ['application_no' => $application->application_no])
            ->with('submitted', true)
            ->with('success_message', config('classivo-front-office.admission.success_message'));
    }

    public function status(Request $request): View
    {
        $application = null;
        $searched = false;

        if ($request->filled('application_no') && config('classivo-front-office.admission.status_lookup_enabled')) {
            $searched = true;
            $found = OnlineAdmission::query()
                ->withoutGlobalScopes()
                ->where('school_id', current_school_id())
                ->where('application_no', trim((string) $request->input('application_no')))
                ->with('schoolClass')
                ->first();

            // One generic answer for "no such number" and "details do not match".
            if ($found !== null && (AdmissionAccess::allows($found) || AdmissionAccess::verifies($found, $request->input('verifier')))) {
                AdmissionAccess::grant($found);
                $application = $found;
            }
        }

        return view('classivo-front-office::admission.status', [
            'lookupEnabled' => (bool) config('classivo-front-office.admission.status_lookup_enabled'),
            'fee' => (float) config('classivo-front-office.admission.application_fee', 0),
            'application' => $application,
            'searched' => $searched,
            'application_no' => $request->input('application_no'),
        ]);
    }

    private function classOptions()
    {
        return SchoolClass::query()
            ->withoutGlobalScopes()
            ->where('school_id', current_school_id())
            ->when(current_session_id(), fn ($q, $id) => $q->where('session_id', $id))
            ->orderBy('numeric_order')
            ->get(['id', 'name']);
    }
}
