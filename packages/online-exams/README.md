# classivo/online-exams

Online (computer-based) examinations for Classivo ERP: a reusable question bank, timed exams, a student exam-taking screen, auto-grading, manual grading of descriptive answers, ranking and result publishing. Laravel 12 + Filament 4. MIT licensed.

- Question bank with 8 types: single choice, multiple response, true/false, fill in the blank, numeric (all auto-graded), short answer, long answer, matching (graded manually). Groups and difficulty levels.
- Exams scoped to a class (and optionally section / subject), availability window, duration, attempts allowed, negative marking, shuffled questions and options, manual or random-from-bank question selection.
- Student panel pages: exam list, instructions, sticky countdown, question palette, save and next, mark for review, double-confirmed submit, answer review.
- The server owns the clock: every action checks the deadline, an expired attempt is auto-submitted and graded, and a scheduled command closes attempts of students who left.
- Results: score, percentage, correct / wrong / unanswered, pass / fail, competition ranking, publish and unpublish.
- Deny-by-default permissions, English and Hindi labels, events for integration. See `INTEGRATION.md`.

```bash
composer install && vendor/bin/phpunit
```
