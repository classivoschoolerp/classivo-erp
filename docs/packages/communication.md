# classivo/communication

Notices, messages, email/SMS/WhatsApp, diary, homework, feedback, complaints, parent-teacher meetings and task allocation.

Status: in progress

## What it does

This package is how the school talks to students, parents and staff, and how staff share work.

- **Notices and events.** Post notices to a chosen audience, with a publish time. Keep an events and holidays list.
- **Send message.** Send email, SMS, WhatsApp and in-app messages to a group. Use email and SMS/WhatsApp templates. Schedule messages for later. Every send is written to a communication log.
- **Messages.** One-to-one chat inbox.
- **Diary.** Teachers send diary entries home. Families acknowledge them, and staff can remind those who have not.
- **Homework.** Teachers assign homework, students submit, teachers evaluate.
- **Feedback.** Run feedback campaigns, read and reply to answers (anonymous answers can be allowed), mark them resolved.
- **Complaints.** Record complaints with types and resolve them.
- **Parent-teacher meetings.** Parents request meetings, teachers respond.
- **Tasks.** Assign tasks to staff, with checklists, and watch them on a work allocation board.
- **Notification settings** to choose what is sent.

Students, teachers and parents each get their own pages in their own panel.

SMS and WhatsApp use a driver. Only a `log` driver ships. It records the message and writes a log line, and nothing leaves the server. You add a real gateway from your own code.

## Screens

Admin panel:

| Screen | What it does | Where in the panel menu |
|---|---|---|
| Notices | Create and schedule notices. | Communication |
| Events and holidays | Events list. | Communication |
| Email templates | Reusable email text. | Communication |
| SMS / WhatsApp templates | Reusable SMS and WhatsApp text. | Communication |
| Scheduled messages | Messages sent later. | Communication |
| Communication log | History of what was sent. | Communication |
| Send message | Send a message to an audience. | Communication |
| Messages | One-to-one chat inbox. | Communication |
| Notification settings | Choose notifications. | Communication |
| Diary | Diary entries. | Academics |
| Homework | Assign homework. | Academics |
| Homework submissions | See and evaluate submissions. | Academics |
| Feedback campaigns | Create feedback campaigns. | Communication |
| Feedback inbox | Read, reply to and resolve feedback. | Communication |
| Complaints | Complaints. | Communication |
| Complaint types | Complaint type list. | Communication |
| Parent-teacher meetings | Meeting requests. | Communication |
| Tasks | Assign tasks. | Work allocation |
| Work allocation board | Dashboard of tasks. | Work allocation |

Teacher panel: Notices, Homework, Homework submissions, Diary, My tasks, Feedback about me, Meeting requests.

Student panel: Notices, Homework, Diary, Feedback.

Guardian panel: Notices, Homework, Diary, Feedback, Meetings.

Teacher, student and guardian pages sit in the group "My school" or "Academics" as set in each page. TODO: confirm exact group of each portal page.

## Permissions

Denied by default. Resource permissions each have `view`, `create`, `update`, `delete`:

- `communication.notices.*`, `communication.events.*`, `communication.email_templates.*`, `communication.sms_templates.*`, `communication.scheduled.*`
- `diary.*`, `homework.*`, `feedback.campaigns.*`, `complaints.*`, `complaint_types.*`, `ptm.*`, `tasks.*`

Other permissions:

| Group | Permission |
|---|---|
| Sending | `communication.send`, `communication.messages`, `communication.notification_settings` |
| Logs | `communication.logs.view`, `communication.logs.delete` |
| Homework | `homework.evaluate` |
| Diary | `diary.publish`, `diary.remind` |
| Feedback | `feedback.submissions.view`, `feedback.submissions.reply`, `feedback.submissions.resolve`, `feedback.submit` |
| Complaints | `complaints.resolve` |
| Meetings | `ptm.respond`, `ptm.request` |
| Tasks | `tasks.assign`, `tasks.dashboard` |
| Portal access | `communication.panel.teacher`, `communication.panel.student`, `communication.panel.guardian` |

With spatie/laravel-permission, run `CommunicationPermissionSeeder`. It creates the permissions and grants them to roles listed in `grant_to_roles` (default: none). Without spatie, each ability needs a true `is_admin` on the user.

## Configuration

File: `config/classivo-communication.php`.

| Key | Default | Meaning |
|---|---|---|
| `define_gates` | `true` | Without spatie, abilities fall back to `is_admin`. |
| `grant_to_roles` | `[]` | Roles that get every permission from the seeder. |
| `queue` | env `CLASSIVO_COMMUNICATION_QUEUE` (none) | Queue name for send jobs. Empty means the default queue. |
| `sms_credit_length` | `160` | Characters that count as one SMS credit. |
| `channels.sms.driver` | `log` (env `CLASSIVO_SMS_DRIVER`) | SMS driver. |
| `channels.sms.from` | env `CLASSIVO_SMS_FROM` | SMS sender id. |
| `channels.whatsapp.driver` | `log` (env `CLASSIVO_WHATSAPP_DRIVER`) | WhatsApp driver. |
| `channels.whatsapp.from` | env `CLASSIVO_WHATSAPP_FROM` | WhatsApp sender. |
| `channels.email.mailer` | env `CLASSIVO_COMMUNICATION_MAILER` (default mailer) | Mailer for email. |
| `channels.email.from.address` | env `MAIL_FROM_ADDRESS` | From address. |
| `channels.email.from.name` | env `MAIL_FROM_NAME` | From name. |
| `task_related` | `[]` | Extra models a task can link to. The `event` type is always there. |
| `dedicated_panel_roles` | Student, Parent / Guardian, Teacher, Class Teacher | Roles not counted as back office for an Admin audience. |
| `admin_role` | `Super Admin` | Role told about new feedback and overdue tasks. |

Commands, run every minute by the scheduler: `communication:dispatch-scheduled` (sends due scheduled messages) and `communication:announce-notices` (announces notices whose publish time has come).

To add a gateway: `app(\Classivo\Communication\Communication\ChannelManager::class)->extend('sms', 'my-gateway', fn () => new MySmsGateway());` then set `CLASSIVO_SMS_DRIVER=my-gateway`.

## Events

Emitted:

| Class | When | Payload |
|---|---|---|
| `Classivo\Communication\Events\NoticeAnnounced` | A live notice is announced (once). | `notice` |
| `Classivo\Communication\Events\DiaryPublished` | A diary entry is sent home. | `diary` |
| `Classivo\Communication\Events\HomeworkAssigned` | Homework is created and submissions are created for the roster. | `homework` |
| `Classivo\Communication\Events\ChatMessageSent` | A one-to-one message is saved and its notification sent. | `message` |

Listened: none found in the code.

## Install

```bash
composer require classivo/communication
php artisan migrate
```

Admin panel:

```php
$panel->plugin(\Classivo\Communication\CommunicationPlugin::make())
```

Teacher panel:

```php
$panel->plugin(\Classivo\Communication\TeacherPlugin::make())
```

Student panel:

```php
$panel->plugin(\Classivo\Communication\StudentPlugin::make())
```

Guardian panel:

```php
$panel->plugin(\Classivo\Communication\GuardianPlugin::make())
```

Needs `classivo/core`. `classivo/students` and `classivo/hr` are needed at run time (students, guardians and staff). `spatie/laravel-permission` is suggested.

## Known limitations

- Only the `log` driver for SMS and WhatsApp ships. Real delivery needs your own gateway class.
- Push notifications are not part of this package. Listen to `NoticeAnnounced` and the other events to add them.
- The package is still being built, so screens and fields can change.
