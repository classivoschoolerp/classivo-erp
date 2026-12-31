# classivo/communication

Communication module of Classivo ERP, a school management kit built on Laravel and Filament.

- Notices and the academic calendar (events, holidays) with role and class-section targeting
- Messaging: email through Laravel Mail, in-app (database) notifications, SMS and WhatsApp through a
  driver interface (log driver included), reusable email and SMS templates with shortcodes, scheduled
  messages, one-to-one inbox, communication log, notification settings matrix
- Diary with parent acknowledgement tracking and reminders
- Homework with a submission per student and evaluation
- Feedback campaigns (surveys, open feedback), reply threads and anonymous answers
- Complaints and complaint types
- Parent-teacher meetings
- Work allocation: tasks, assignees, checklists and a board
- Teacher, student and guardian panel pages for all of the above
- Permissions are deny by default (spatie/laravel-permission); English and Hindi labels

See `INTEGRATION.md` for setup. Tests: `composer install && vendor/bin/phpunit` (sqlite in memory).

MIT licence, Copyright (c) 2026 PRS CloudTech Private Limited.
