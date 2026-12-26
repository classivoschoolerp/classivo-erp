# classivo/front-office

The school reception desk: enquiries, visitors, gate passes, calls, post, invitations, online admission and the website contact inbox.

## What it does

This package helps the front office staff keep records of who contacts the school.

- **Admission enquiries.** Record a parent's enquiry, add follow-ups, change its status. A stats box shows total, active, follow-up due, won and admitted.
- **Visitor book.** Check visitors in and out, tell the person they came to meet, print a visitor pass.
- **Gate passes.** Make and process gate passes, and print them.
- **Phone call log** and **postal registers** (post sent and post received, with attachments).
- **Invitee events.** Make a guest list for an event, add guests from parents, staff or alumni records, check guests in. Guests get a link to reply (RSVP).
- **Online admission.** The school gets a public form. Staff review each application, mark the fee as paid and convert the application into a student.
- **Contact enquiries.** Messages sent from the public contact page.

Public pages (no login): `/admission`, `/admission/status`, `/contact-us`, `/invitation/{token}`.

There is no payment gateway here. The applicant pays the school, and staff press "Mark paid".

## Screens

| Screen | What it does | Where in the panel menu |
|---|---|---|
| Admission Enquiries | Enquiries with follow-ups and a stats widget. | Front Office |
| Enquiry Sources | List of where enquiries come from. | Front Office |
| Enquiry References | List of reference names for enquiries. | Front Office |
| Visit Purposes | List of reasons for a visit. | Front Office |
| Visitor Book | Check in, check out, notify host, print pass. | Front Office |
| Gate Passes | Create, process and print gate passes. | Front Office |
| Phone Call Log | Record incoming and outgoing calls. | Front Office |
| Postal Dispatch | Register of post sent. | Front Office |
| Postal Receive | Register of post received. | Front Office |
| Invitee Events | Events with guest list, bulk add and check-in. | Front Office |
| Online Admissions | Review applications, mark fee paid, convert to student. | Front Office |
| Contact Enquiries | Inbox of website contact messages. | Front Office |

## Permissions

Permissions are denied by default.

Per screen, four permissions each (`view`, `create`, `update`, `delete`):

- `front_office.enquiries.*`
- `front_office.enquiry_sources.*`
- `front_office.enquiry_references.*`
- `front_office.visit_purposes.*`
- `front_office.visitors.*`
- `front_office.gate_passes.*`
- `front_office.phone_calls.*`
- `front_office.postal_records.*`
- `front_office.invitee_events.*`
- `front_office.online_admissions.*`
- `front_office.contact_enquiries.*`

Extra permissions:

| Group | Permission |
|---|---|
| Enquiries | `front_office.enquiries.followup`, `front_office.enquiries.change_status`, `front_office.enquiries.stats` |
| Visitors | `front_office.visitors.check_out`, `front_office.visitors.notify`, `front_office.visitors.print` |
| Gate passes | `front_office.gate_passes.process`, `front_office.gate_passes.print` |
| Invitees | `front_office.invitees.manage`, `front_office.invitees.check_in`, `front_office.invitees.bulk_add` |
| Online admissions | `front_office.online_admissions.review`, `front_office.online_admissions.convert`, `front_office.online_admissions.mark_paid` |

With spatie/laravel-permission, run `FrontOfficePermissionSeeder`. It creates the permissions and gives them to the roles named in `grant_to_roles` (the roles must already exist). By default no role is named. Without spatie, each ability is allowed only for a user with a true `is_admin` value.

## Configuration

File: `config/classivo-front-office.php`.

| Key | Default | Meaning |
|---|---|---|
| `student_model` | `Classivo\Students\Models\Student` | Student model class. |
| `staff_model` | `Classivo\Hr\Models\Staff` | Staff model class. Optional. Without it, staff pickers are hidden. |
| `invitee_sources.guardian` | `Classivo\Students\Models\Guardian` | Source for bulk-adding parents. |
| `invitee_sources.staff` | `Classivo\Hr\Models\Staff` | Source for bulk-adding staff. |
| `invitee_sources.alumni` | `Classivo\StudentLife\Models\Alumni` | Source for bulk-adding alumni. A source whose class is missing is hidden. |
| `disk` | `public` (env `CLASSIVO_FRONT_OFFICE_DISK`) | Disk for attachments and visitor photos. |
| `pdf.middleware` | `web`, `auth`, core `ResolveTenantContext` | Middleware for the print routes. |
| `pdf.paper` | `a5` | Paper size of prints. |
| `public.enabled` | `true` | Set to false to register no public routes. |
| `public.prefix` | empty | URL prefix for public pages. |
| `public.middleware` | `web`, core `ResolveTenantContext` | Middleware for public pages. |
| `public.throttle.apply` | `10,1` | Limit for the admission form (per minute). |
| `public.throttle.status` | `15,1` | Limit for the status lookup. |
| `public.throttle.contact` | `10,1` | Limit for the contact form. |
| `public.throttle.rsvp` | `20,1` | Limit for RSVP. |
| `admission.enabled` | `true` (env `CLASSIVO_ADMISSION_ENABLED`) | Opens or closes the online admission form. |
| `admission.fields` | gender, date_of_birth, class_id, previous_school, email, phone, guardian_name, guardian_phone, address | Optional fields on the form. First name is always asked. |
| `admission.application_fee` | `0` (env `CLASSIVO_ADMISSION_FEE`) | Application fee amount. |
| `admission.terms` | `null` | Terms text shown on the form. |
| `admission.success_message` | `null` | Message shown after submit. |
| `admission.status_lookup_enabled` | `true` | Lets applicants look up their status. |
| `define_gates` | `true` | Without spatie, abilities fall back to `is_admin` on the user. |
| `grant_to_roles` | `[]` | Role names that the permission seeder gives every front office permission. |

## Events

Emitted (all payloads are plain values):

| Class | When | Payload |
|---|---|---|
| `Classivo\FrontOffice\Events\OnlineAdmissionSubmitted` | The public form creates an application. | `applicationId`, `applicationNo`, `fee`, `schoolId`, `branchId` |
| `Classivo\FrontOffice\Events\OnlineAdmissionFeePaid` | Staff mark the fee as paid. | `applicationId`, `applicationNo`, `amount`, `reference`, `schoolId`, `branchId` |
| `Classivo\FrontOffice\Events\VisitorWaiting` | Reception notifies the person a visitor came to see. | `visitorId`, `visitorName`, `persons`, `tokenNo`, `inTime`, `hostType`, `hostId`, `note`, `schoolId`, `branchId` |

This package sends no message itself. A communication module can listen to `VisitorWaiting`. Converting an application goes through the students package, which fires its own `StudentAdmitted` event.

Listened: none.

## Install

```bash
composer require classivo/front-office
php artisan migrate
php artisan storage:link
```

Register the plugin on the panel:

```php
->plugin(\Classivo\FrontOffice\FrontOfficePlugin::make())
```

Needs `classivo/core` and `classivo/students`. `classivo/hr` is optional (staff). PDF prints use `barryvdh/laravel-dompdf`. Optional publish tags: `classivo-front-office-config`, `classivo-front-office-lang`, `classivo-front-office-views`. Demo data: `FrontOfficeSeeder`.

## Known limitations

- No online payment. The application fee is recorded by hand with "Mark paid".
- The package sends no SMS, email or push. It only fires events.
- Alumni bulk-add needs the student-life package or your own model.
- Public pages need the tenant middleware from core (or your own) to know which school they belong to.
