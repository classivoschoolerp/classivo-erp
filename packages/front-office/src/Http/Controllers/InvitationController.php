<?php

namespace Classivo\FrontOffice\Http\Controllers;

use Classivo\FrontOffice\Models\Invitee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

/**
 * Public RSVP page. An invitee opens the link that carries their unique token and
 * answers yes / no / maybe with a headcount. Lookup is by the globally unique token.
 */
class InvitationController extends Controller
{
    public function show(string $token): View
    {
        $invitee = $this->resolve($token);

        return view('classivo-front-office::invitation', [
            'invitee' => $invitee,
            'event' => $invitee->inviteeEvent,
        ]);
    }

    public function rsvp(Request $request, string $token): RedirectResponse
    {
        $invitee = $this->resolve($token);

        abort_unless($invitee->inviteeEvent?->acceptsRsvp(), 403, __('classivo-front-office::front-office.public.invitation.closed'));

        // The invitee plus the guests the school allowed them to bring.
        $data = $request->validate([
            'rsvp_status' => ['required', 'in:yes,no,maybe'],
            'rsvp_headcount' => ['nullable', 'integer', 'min:1', 'max:'.(1 + (int) $invitee->guest_count)],
        ]);

        $invitee->recordRsvp($data['rsvp_status'], $data['rsvp_headcount'] ?? null);

        return redirect()
            ->route('classivo-front-office.invitation', $token)
            ->with('status', __('classivo-front-office::front-office.public.invitation.thanks'));
    }

    private function resolve(string $token): Invitee
    {
        return Invitee::withoutGlobalScopes()->with('inviteeEvent')->where('token', $token)->firstOrFail();
    }
}
