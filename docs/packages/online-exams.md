# classivo/online-exams

Computer-based exams for school: a question bank, timed exams, auto-grading, manual grading, ranks and published results.

## What it does

Teachers keep a bank of questions. They build an exam from the bank, either by picking questions by hand or by drawing random ones. Students sit the exam on screen with a timer.

- There are 8 question types: single choice, multiple response, true/false, fill in the blank and numeric (all marked by the system), and short answer, long answer and matching (marked by a teacher).
- Questions can be grouped and given a difficulty level. Questions can be imported from a CSV file.
- An exam has a start time, an end time, a duration, a number of attempts, pass marks and optional negative marking. It can shuffle questions and options.
- A student sees a question palette and can mark questions for review.
- When time runs out, the attempt is submitted by the system. A scheduled command also submits attempts that were left open.
- Teachers grade descriptive answers by hand. Ranks are worked out for each exam.
- Results stay hidden until a teacher publishes them. Parents can then see the published results of their children.
- A printable question paper and answer key are available as PDF.

## Screens

| Screen | What it does | Where in the panel menu |
|---|---|---|
| Question Bank | Add, edit and import questions. | Online Examination (admin panel) |
| Question Groups | Group questions. | Online Examination |
| Question Levels | Difficulty levels (Easy, Medium, Hard by default seed). | Online Examination |
| Online Exams | Create exams, add questions (manual or random), publish or unpublish results, download question paper and answer key. | Online Examination |
| Online Exam Results | See attempts, scores and ranks. Grade descriptive answers, re-rank, auto-submit expired attempts, publish results. | Online Examination |
| Online Exams (student) | List of exams open for the student's class. | Student panel |
| Take Online Exam (student) | The exam screen with timer and palette. | Student panel (opened from the list) |
| Online Exam Results (parent) | Read-only published results of the child. | Guardian panel |

## Permissions

Each ability is a permission string. Access is denied unless the host app defines its own Gate for the ability, or the user holds the permission through spatie/laravel-permission. The package does not give any permission to a role by itself.

| Group | Permission | Allows |
|---|---|---|
| Admin / teacher | `online_exam.manage_questions` | Question bank, groups, levels, CSV import. |
| Admin / teacher | `online_exam.manage_exams` | Create, edit and delete exams, add questions, download paper and answer key PDF. |
| Admin / teacher | `online_exam.view_results` | See attempts, scores and ranks. |
| Admin / teacher | `online_exam.grade` | Grade descriptive answers by hand. |
| Admin / teacher | `online_exam.publish_results` | Publish or unpublish results. |
| Student panel | `online_exam.take` | See and sit exams. |
| Guardian panel | `online_exam.view_child_results` | See published results of their children. |

## Configuration

File: `config/classivo-online-exams.php`. Publish with the tag `classivo-online-exams-config`.

| Key | Default | Meaning |
|---|---|---|
| `abilities.manage_questions` | `online_exam.manage_questions` | Permission name for the question bank. |
| `abilities.manage_exams` | `online_exam.manage_exams` | Permission name for exam management. |
| `abilities.view_results` | `online_exam.view_results` | Permission name for viewing results. |
| `abilities.grade` | `online_exam.grade` | Permission name for manual grading. |
| `abilities.publish_results` | `online_exam.publish_results` | Permission name for publishing. |
| `abilities.take` | `online_exam.take` | Permission name for sitting exams. |
| `abilities.view_child_results` | `online_exam.view_child_results` | Permission name for the guardian page. |
| `grace_seconds` | `5` | Seconds after the deadline when a late save is still accepted. After that the attempt is auto-submitted. |
| `schedule_auto_submit` | `true` | Runs `online-exams:auto-submit` every minute on the scheduler. |
| `route_prefix` | `online-exams` | URL prefix for the PDF routes. |
| `route_middleware` | `[]` | Extra middleware for the PDF routes. `web` and `auth` are always added. |

Other pieces: the command `online-exams:auto-submit`; the contract `Classivo\OnlineExams\Contracts\AttemptGate`, consulted before a student starts an attempt (default allows everyone, so a host can require, for example, a paid fee). The seeder `OnlineExamsDefaultsSeeder` adds the Easy, Medium and Hard levels.

## Events

Emitted:

| Class | When | Payload |
|---|---|---|
| `Classivo\OnlineExams\Events\OnlineExamAttemptSubmitted` | An attempt was submitted and auto-graded. | `exam`, `attempt`, `autoSubmitted` (true when the timer or command submitted it) |
| `Classivo\OnlineExams\Events\OnlineExamAttemptGraded` | A descriptive answer was graded by hand and the attempt was re-added up. | `exam`, `attempt` |
| `Classivo\OnlineExams\Events\OnlineExamResultsPublished` | Results were published. | `exam` |
| `Classivo\OnlineExams\Events\OnlineExamResultsUnpublished` | Results were withdrawn. | `exam` |

Listened: none.

## Install

```bash
composer require classivo/online-exams
php artisan migrate
```

Add to the admin / teacher panel:

```php
->plugin(\Classivo\OnlineExams\OnlineExamsPlugin::make())
```

Student panel:

```php
->plugin(\Classivo\OnlineExams\OnlineExamsStudentPlugin::make())
```

Guardian panel:

```php
->plugin(\Classivo\OnlineExams\OnlineExamsGuardianPlugin::make())
```

Needs `classivo/core`, `classivo/students`, `filament/filament` ^4 and `barryvdh/laravel-dompdf`. Use `spatie/laravel-permission` to grant the permissions. The signed-in student is found through `students.user_id`. A guardian is found through `guardians.user_id` and the student-guardian link.

## Known limitations

- The exam fee field is for information only. Collecting the fee is up to the host app, through `AttemptGate`.
- Short answer, long answer and matching questions need a teacher to grade them. Scores can change after grading.
- The countdown runs in the browser. The server checks the deadline and decides.
- Copying scores into report cards or telling parents is not done here. Listen to the events for that.
