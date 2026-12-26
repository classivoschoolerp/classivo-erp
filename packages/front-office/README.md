# classivo/front-office

Front office module for Classivo ERP (Laravel 12, Filament 4): admission enquiries with follow-ups,
visitor book, gate passes, phone call log, postal dispatch/receive registers, invitee events with
RSVP, online admission (public form) and the website contact inbox.

- Public pages: `/admission`, `/admission/status`, `/contact-us`, `/invitation/{token}`
- Permissions are deny-by-default (`front_office.*`, spatie/laravel-permission compatible)
- English and Hindi labels (`lang/en`, `lang/hi`)
- No payment gateway: the online admission fee is collected by the school and recorded with
  "Mark fee paid"; `OnlineAdmissionSubmitted` and `OnlineAdmissionFeePaid` events let other modules react
- `VisitorWaiting` event is dispatched when reception notifies a host; delivery is left to a communication module

See `INTEGRATION.md` for setup. MIT licensed.
