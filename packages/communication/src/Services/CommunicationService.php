<?php

namespace Classivo\Communication\Services;

use Classivo\Communication\Communication\AudienceResolver;
use Classivo\Communication\Communication\ChannelManager;
use Classivo\Communication\Communication\Recipient;
use Classivo\Communication\Communication\TemplateRenderer;
use Classivo\Communication\Events\ChatMessageSent;
use Classivo\Communication\Events\NoticeAnnounced;
use Classivo\Communication\Jobs\SendCommunicationJob;
use Classivo\Communication\Models\CommunicationLog;
use Classivo\Communication\Models\EmailTemplate;
use Classivo\Communication\Models\Message;
use Classivo\Communication\Models\Notice;
use Classivo\Communication\Models\NotificationSetting;
use Classivo\Communication\Models\SmsTemplate;
use Classivo\Communication\Notifications\SchoolEventNotification;
use Classivo\Communication\Support\RoleHolders;
use Classivo\Communication\Support\TimetableLookup;
use Classivo\Core\Models\ClassTeacher;
use Classivo\Hr\Models\Staff;
use Classivo\Students\Models\Guardian;
use Classivo\Students\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * The single dispatch path for outbound messaging.
 *
 * send() resolves recipients, renders the template shortcodes per recipient,
 * writes ONE communication_logs row per recipient (status = queued) and hands the
 * delivery to a queued {@see SendCommunicationJob}, so the request never blocks on
 * a gateway. The job flips the row to sent / failed. No credentials are needed:
 * the log driver always "succeeds" and records the intent.
 *
 * dispatchEvent() is the automatic-notification entry point (admission, notice,
 * message, ...): it fires only on the channels enabled for the event in
 * notification_settings, and is fail-closed when nothing is enabled.
 */
class CommunicationService
{
    /** Recipient type => morph class for the communication_logs polymorphic link. */
    private function morphFor(string $type): ?string
    {
        return match ($type) {
            'student' => Student::class,
            'guardian' => Guardian::class,
            'staff' => Staff::class,
            'user' => config('classivo.user_model'),
            default => null,
        };
    }

    /** Resolved templates for the life of THIS instance. @var array<string, array<string, mixed>> */
    private array $templateCache = [];

    public function __construct(
        private ChannelManager $channels,
        private AudienceResolver $audiences,
        private TemplateRenderer $renderer,
    ) {}

    /** Forget memoised templates (tests, or a worker that edits one mid-process). */
    public function flushTemplateCache(): void
    {
        $this->templateCache = [];
    }

    /**
     * Whether automatic event triggers should fire in the current runtime: from web
     * actions and the test suite yes, during console seeding and one-off artisan
     * runs no, so bulk seeders stay fast and do not flood the log.
     */
    public static function autoTriggersEnabled(): bool
    {
        return ! app()->runningInConsole() || app()->runningUnitTests();
    }

    /**
     * Send one message over one channel to a resolved audience. Returns the logs.
     *
     * @param  array<string, mixed>|Collection<int, Recipient>  $recipients  envelope or resolved list
     * @param  array{subject?: ?string, body?: string, template_type?: ?string, template_id?: ?int}  $message
     * @param  array<string, mixed>  $meta  event, vars, sent_by, school_id, branch_id, dlt_template_id, ...
     * @return Collection<int, CommunicationLog>
     */
    public function send(string $channel, array|Collection $recipients, array $message, array $meta = []): Collection
    {
        if (! $this->channels->supports($channel)) {
            return collect();
        }

        $recipients = $recipients instanceof Collection ? $recipients : $this->audiences->resolve($recipients);

        $vars = $meta['vars'] ?? [];
        $subjectTpl = $message['subject'] ?? null;
        $bodyTpl = $message['body'] ?? '';
        $sentBy = $meta['sent_by'] ?? auth()->id();
        $baseSendMeta = $this->driverMeta($channel, $message, $meta);

        $logs = collect();

        foreach ($recipients as $recipient) {
            /** @var Recipient $recipient */
            $context = $recipient->shortcodeContext($vars);
            $subject = $subjectTpl !== null ? $this->renderer->render($subjectTpl, $context) : null;
            $body = $this->renderer->render($bodyTpl, $context);
            $address = $recipient->addressFor($channel);

            if (empty($address)) {
                $logs->push($this->writeLog($channel, $recipient, $subject, $body, $message, $meta, $sentBy, [
                    'status' => 'failed',
                    'gateway' => null,
                    'gateway_response' => 'No '.($channel === 'email' ? 'email' : 'phone').' on file',
                    'credits' => 0,
                ]));

                continue;
            }

            // Write the log up front (queued), then hand delivery to a job. Under
            // QUEUE_CONNECTION=sync the job runs inline and flips the row before we return.
            $log = $this->writeLog($channel, $recipient, $subject, $body, $message, $meta, $sentBy, [
                'status' => 'queued',
                'gateway' => null,
                'gateway_response' => null,
                'credits' => 0,
                'recipient_address' => $address,
            ]);

            $dispatch = SendCommunicationJob::dispatch($log->id, $channel, $address, $subject, $body, $baseSendMeta);

            if ($queue = config('classivo-communication.queue')) {
                $dispatch->onQueue($queue);
            }

            // The PendingDispatch fires on destruct; force it now.
            unset($dispatch);

            $logs->push($log);
        }

        return $logs->map(fn (CommunicationLog $log): CommunicationLog => $log->refresh());
    }

    /**
     * Driver-facing meta for a send: the sender, and for SMS the DLT ids from the
     * template, and for WhatsApp an optional template name.
     *
     * @param  array<string, mixed>  $message
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    private function driverMeta(string $channel, array $message, array $meta): array
    {
        $out = [];

        if (in_array($channel, ['sms', 'whatsapp'], true)) {
            $from = $meta['from'] ?? config("classivo-communication.channels.{$channel}.from");
            if ($from) {
                $out['from'] = $from;
            }
        }

        if ($channel === 'sms') {
            foreach (['dlt_template_id', 'dlt_entity_id', 'dlt_sender_id'] as $key) {
                $value = $message[$key] ?? $meta[$key] ?? null;
                if ($value) {
                    $out[$key] = $value;
                }
            }
        }

        if ($channel === 'whatsapp') {
            foreach (['wa_template', 'wa_template_lang', 'wa_components'] as $key) {
                if (! empty($meta[$key])) {
                    $out[$key] = $meta[$key];
                }
            }
        }

        return $out;
    }

    /**
     * Fire an automatic notification for an event across the channels enabled in
     * notification_settings. Fail-closed: no enabled channel means nothing is sent.
     *
     * @param  array<string, mixed>|Collection<int, Recipient>  $audience
     * @param  array<string, mixed>  $vars  extra shortcodes ({amount}, {exam_name}, ...)
     * @param  array<string, mixed>  $meta  may carry 'fallback' => ['subject' =>, 'body' =>]
     * @return Collection<int, CommunicationLog>
     */
    public function dispatchEvent(string $event, array|Collection $audience, array $vars = [], array $meta = []): Collection
    {
        $logs = collect();
        $fallback = $meta['fallback'] ?? [];

        // Pin the matrix lookup to the audience's own school; console queries are
        // not tenant-scoped, so a sweep across schools must name it.
        $schoolId = empty($meta['school_id']) ? null : (int) $meta['school_id'];
        $enabled = NotificationSetting::enabledChannels($event, $schoolId);

        if ($enabled === []) {
            return $logs;
        }

        // The gate ($event) and the template are two different questions.
        // meta.template_events names MORE SPECIFIC template events to prefer,
        // most specific first, without needing a settings row for each.
        $templateEvents = array_merge(array_values((array) ($meta['template_events'] ?? [])), [$event]);

        $audience = $audience instanceof Collection ? $audience : $this->audiences->resolve($audience);

        // `in_app` is not an outbound gateway: it is a row in Laravel's
        // `notifications` table, so it has no ChannelManager driver.
        if (in_array('in_app', $enabled, true)) {
            $this->sendInApp($event, $audience, $vars, $fallback, $templateEvents, $schoolId);
        }

        foreach ($enabled as $channel) {
            if (! $this->channels->supports($channel)) {
                continue;
            }

            $message = $this->templateFor($templateEvents, $channel, $schoolId) ?: $fallback;

            if (empty($message['body'])) {
                continue;
            }

            $logs = $logs->merge(
                $this->send($channel, $audience, $message, array_merge($meta, ['event' => $event, 'vars' => $vars]))
            );
        }

        return $logs;
    }

    // ------------------------------------------------------------ notices ----

    /**
     * Fire the `notice` event for a notice that has just been published. Never
     * throws: a comms hiccup must not fail the notice that was just saved.
     *
     * @return Collection<int, CommunicationLog> gateway logs only; see dispatchEvent()
     */
    public function dispatchNotice(Notice $notice): Collection
    {
        try {
            // Announce exactly once: whichever of the immediate path and the
            // scheduled sweep reaches a live notice first stamps announced_at.
            if ($notice->announced_at !== null) {
                return collect();
            }

            // A draft, a future notice or an expired one is not announced. A future
            // notice is left un-stamped so the sweep picks it up when its window opens.
            if (! $notice->isLiveNow()) {
                return collect();
            }

            // Stamp before dispatching, so an overlapping run can never announce twice.
            $notice->forceFill(['announced_at' => now()])->saveQuietly();

            NoticeAnnounced::dispatch($notice);

            $recipients = $this->noticeAudience($notice);

            if ($recipients->isEmpty()) {
                return collect();
            }

            $body = static::plainNoticeBody($notice->body) ?: $notice->title;

            return $this->dispatchEvent('notice', $recipients, [
                'notice_title' => $notice->title,
                'notice_body' => $body,
                'priority' => Notice::priorityOptions()[$notice->priority] ?? $notice->priority,
                'date' => ($notice->publish_at ?? now())->format('d M Y'),
            ], [
                'school_id' => $notice->school_id,
                'branch_id' => $notice->branch_id,
                'sent_by' => $notice->created_by,
                'fallback' => ['subject' => $notice->title, 'body' => $body],
            ]);
        } catch (\Throwable $e) {
            Log::warning('Notice notification failed: '.$e->getMessage(), ['notice' => $notice->id]);

            return collect();
        }
    }

    /**
     * Who a notice is addressed to, read from its own {roles, class_section_ids}
     * envelope. This is the inverse of {@see Notice::scopeVisibleToAudience()}.
     * An empty axis means "no restriction", not "nobody":
     *
     *   roles []                 every group (school-wide)
     *   roles ['Teacher']        teachers only
     *   class_section_ids [7]    students of section 7 (+ their guardians) and the
     *                            teachers assigned to it, nobody else
     *
     * The author is never notified of their own notice.
     *
     * @return Collection<int, Recipient>
     */
    public function noticeAudience(Notice $notice): Collection
    {
        $roles = $notice->audienceRoles();
        $sectionIds = array_values(array_filter(array_map('intval', $notice->audienceClassSectionIds())));

        $everyone = $roles === [] || in_array('Public', $roles, true);
        $wants = fn (array $names): bool => $everyone || array_intersect($names, $roles) !== [];

        $recipients = collect();

        $wantsStudents = $wants(['Student']);
        $wantsParents = $wants(['Parent / Guardian', 'Parent', 'Guardian']);

        if ($wantsStudents || $wantsParents) {
            $students = $this->noticeStudents($sectionIds);

            if ($wantsStudents) {
                $recipients = $recipients->merge($students->map(fn (Student $s): Recipient => Recipient::fromStudent($s)));
            }

            if ($wantsParents) {
                foreach ($students as $student) {
                    if (($guardian = $student->primaryGuardian()) instanceof Guardian) {
                        $recipients->push(Recipient::fromGuardian($guardian, $student));
                    }
                }
            }
        }

        if ($wants(['Teacher', 'Class Teacher'])) {
            $recipients = $recipients->merge($this->noticeTeachers($sectionIds));
        }

        if ($wants(['Admin'])) {
            $recipients = $recipients->merge($this->backOfficeRecipients());
        }

        $authorId = $notice->created_by !== null ? (int) $notice->created_by : null;

        return $recipients
            // One notification per login: the same person can be reached as a
            // Staff row and as a User row.
            ->unique(fn (Recipient $r): string => $r->userId !== null ? 'user:'.$r->userId : $r->type.':'.$r->id)
            ->reject(fn (Recipient $r): bool => $authorId !== null && $r->userId === $authorId)
            ->values();
    }

    /**
     * Active students addressed by a notice's class-section axis; an empty axis is
     * the whole school. Both the denormalised class_section_id column and the
     * current-session record are read.
     *
     * @param  array<int, int>  $sectionIds
     * @return Collection<int, Student>
     */
    private function noticeStudents(array $sectionIds): Collection
    {
        return Student::query()
            ->where('status', 'active')
            ->when($sectionIds !== [], fn (Builder $query) => $query->where(function (Builder $inner) use ($sectionIds): void {
                $inner->whereIn('class_section_id', $sectionIds)
                    ->orWhereHas('currentSessionRecord', fn (Builder $q) => $q->whereIn('class_section_id', $sectionIds));
            }))
            ->with(['currentSessionRecord', 'guardians'])
            ->get();
    }

    /**
     * Teachers addressed by a notice. School-wide: every user holding a Teacher /
     * Class Teacher role. With sections named: the teachers assigned to those
     * sections in the class-teacher table. A teacher is delivered as their Staff
     * record when one exists (it carries phone and email) and as the bare user
     * otherwise.
     *
     * @param  array<int, int>  $sectionIds
     * @return Collection<int, Recipient>
     */
    private function noticeTeachers(array $sectionIds): Collection
    {
        $userModel = config('classivo.user_model');

        if ($sectionIds === []) {
            $userIds = RoleHolders::of(['Teacher', 'Class Teacher'])->pluck('id');
        } else {
            // Class teachers, plus (when classivo/timetable is installed) everyone with a period in those sections.
            $userIds = ClassTeacher::query()->whereIn('class_section_id', $sectionIds)->pluck('teacher_id')
                ->merge(TimetableLookup::teacherUserIdsForSections($sectionIds));
        }

        $userIds = $userIds->filter()->map(fn ($id): int => (int) $id)->unique()->values();

        if ($userIds->isEmpty()) {
            return collect();
        }

        $staff = Staff::query()->whereIn('user_id', $userIds->all())->get()->keyBy('user_id');

        return $userModel::query()
            ->whereIn('id', $userIds->all())
            ->get()
            ->filter(fn (Model $user): bool => (bool) ($user->is_active ?? true))
            ->map(fn (Model $user): Recipient => ($record = $staff->get($user->getKey())) instanceof Staff
                ? Recipient::fromStaff($record)
                : Recipient::fromUser($user))
            ->values();
    }

    /**
     * The 'Admin' audience: back-office users, meaning anyone holding at least one
     * role that is not a dedicated student / parent / teacher panel role.
     *
     * @return Collection<int, Recipient>
     */
    private function backOfficeRecipients(): Collection
    {
        $userModel = config('classivo.user_model');

        if (! method_exists($userModel, 'roles')) {
            return collect();
        }

        return $userModel::query()
            ->whereHas('roles', fn (Builder $query) => $query->whereNotIn('name', (array) config('classivo-communication.dedicated_panel_roles', [])))
            ->get()
            ->filter(fn (Model $user): bool => (bool) ($user->is_active ?? true))
            ->map(fn (Model $user): Recipient => Recipient::fromUser($user))
            ->values();
    }

    /**
     * A notice body is rich text; a notification (and an SMS) is plain. Tags become
     * a space so `<p>a</p><p>b</p>` reads "a b", and the result is clipped.
     */
    private static function plainNoticeBody(?string $html): string
    {
        $text = html_entity_decode((string) preg_replace('/<[^>]*>/', ' ', (string) $html), ENT_QUOTES | ENT_HTML5);

        return Str::limit(trim((string) preg_replace('/\s+/', ' ', $text)), 500);
    }

    // --------------------------------------------------------------- chat ----

    /** How much of a chat body a notification may carry. */
    private const CHAT_PREVIEW_CHARS = 120;

    /**
     * Fire the `message` event for a one-to-one chat message that has just been
     * saved. Addressed to the recipient only; the sender is never notified of
     * their own line. Never throws.
     *
     * @return Collection<int, CommunicationLog> gateway logs only; see dispatchEvent()
     */
    public function dispatchChatMessage(Message $message): Collection
    {
        try {
            ChatMessageSent::dispatch($message);

            if (! static::autoTriggersEnabled()) {
                return collect();
            }

            $recipient = $message->recipient()->first();

            if (! $recipient instanceof Model) {
                return collect();
            }

            $sender = $message->sender()->first();
            $senderName = trim((string) ($sender?->name ?? '')) ?: __('classivo-communication::communication.chat.new_message');

            return $this->dispatchEvent('message', collect([Recipient::fromUser($recipient)]), [
                'sender_name' => $senderName,
                'date' => ($message->created_at ?? now())->format('d M Y'),
            ], [
                'school_id' => $message->school_id,
                'sent_by' => $message->from_user_id,
                // Subject = who it is from, body = a clipped preview, never the whole message.
                'fallback' => ['subject' => $senderName, 'body' => static::chatPreview($message)],
            ]);
        } catch (\Throwable $e) {
            Log::warning('Chat message notification failed: '.$e->getMessage(), ['message' => $message->id]);

            return collect();
        }
    }

    private static function chatPreview(Message $message): string
    {
        $subject = trim((string) preg_replace('/\s+/', ' ', (string) $message->subject));

        if ($subject !== '') {
            return Str::limit($subject, self::CHAT_PREVIEW_CHARS);
        }

        $body = trim((string) preg_replace('/\s+/', ' ', (string) $message->body));

        return $body !== '' ? Str::limit($body, self::CHAT_PREVIEW_CHARS) : __('classivo-communication::communication.chat.sent_you_a_message');
    }

    // ------------------------------------------------------------- in-app ----

    /**
     * Write one in-app (database) notification per recipient that has a login.
     * Recipients without a linked user are skipped silently: there is no account
     * for the notification to appear on. No communication_logs row is written
     * here, so dispatchEvent()'s return value keeps meaning "gateway logs".
     *
     * @param  Collection<int, Recipient>  $recipients
     * @param  array<string, mixed>  $vars
     * @param  array{subject?: ?string, body?: string}  $fallback
     * @param  list<string>  $templateEvents  candidates, most specific first
     * @return int notifications written
     */
    private function sendInApp(
        string $event,
        Collection $recipients,
        array $vars,
        array $fallback,
        array $templateEvents = [],
        ?int $schoolId = null,
    ): int {
        $message = $this->templateFor($templateEvents === [] ? [$event] : $templateEvents, 'in_app', $schoolId) ?: $fallback;
        $bodyTpl = $message['body'] ?? '';

        if ($bodyTpl === '') {
            return 0;
        }

        $titleTpl = $message['subject'] ?? $fallback['subject'] ?? null;

        $users = config('classivo.user_model')::query()
            ->whereIn('id', $recipients->pluck('userId')->filter()->unique()->values()->all())
            ->get()
            ->keyBy('id');

        $sent = 0;

        foreach ($recipients as $recipient) {
            /** @var Recipient $recipient */
            $user = $recipient->userId ? $users->get($recipient->userId) : null;

            if (! $user instanceof Model) {
                continue;
            }

            $context = $recipient->shortcodeContext($vars);

            $user->notify(new SchoolEventNotification(
                event: $event,
                title: $titleTpl !== null
                    ? $this->renderer->render($titleTpl, $context)
                    : SchoolEventNotification::titleFor($event),
                body: $this->renderer->render($bodyTpl, $context),
            ));

            $sent++;
        }

        return $sent;
    }

    // ---------------------------------------------------------- templates ----

    /**
     * Resolve the active template for an event on a channel. $events is a list so
     * a caller can prefer a more specific template (`fee_reminder_30`) and fall
     * back to the generic one (`fee_reminder`). Naming the school pins the lookup
     * the same in web and console; results are memoised per instance.
     *
     * @param  list<string>|string  $events  candidates, most specific first
     * @return array{subject: ?string, body: string, template_type: string, template_id: int}|array{}
     */
    public function templateFor(array|string $events, string $channel, ?int $schoolId = null): array
    {
        $candidates = array_values(array_filter(
            array_map(fn ($event): string => (string) $event, (array) $events),
            fn (string $event): bool => $event !== '',
        ));

        $cacheKey = $channel.'|'.($schoolId ?? '-').'|'.implode(',', $candidates);

        if (array_key_exists($cacheKey, $this->templateCache)) {
            return $this->templateCache[$cacheKey];
        }

        foreach ($candidates as $event) {
            $resolved = $this->lookUpTemplate($event, $channel, $schoolId);

            if ($resolved !== []) {
                return $this->templateCache[$cacheKey] = $resolved;
            }
        }

        return $this->templateCache[$cacheKey] = [];
    }

    /** @return array{subject: ?string, body: string, template_type: string, template_id: int}|array{} */
    private function lookUpTemplate(string $event, string $channel, ?int $schoolId): array
    {
        if ($channel === 'email') {
            $t = EmailTemplate::query()
                ->when($schoolId !== null, fn (Builder $q) => $q->where('email_templates.school_id', $schoolId))
                ->where('event', $event)
                ->where('is_active', true)
                ->first();

            return $t ? ['subject' => $t->subject, 'body' => $t->body, 'template_type' => 'email', 'template_id' => $t->id] : [];
        }

        $t = SmsTemplate::query()
            ->when($schoolId !== null, fn (Builder $q) => $q->where('sms_templates.school_id', $schoolId))
            ->where('event', $event)
            ->where('channel', $channel === 'whatsapp' ? 'whatsapp' : 'sms')
            ->where('is_active', true)
            ->first();

        return $t ? array_merge(
            ['subject' => null, 'body' => $t->body, 'template_type' => 'sms', 'template_id' => $t->id],
            $t->dltMeta(),
        ) : [];
    }

    /**
     * @param  array<string, mixed>  $message
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>  $overrides
     */
    private function writeLog(
        string $channel,
        Recipient $recipient,
        ?string $subject,
        string $body,
        array $message,
        array $meta,
        ?int $sentBy,
        array $overrides,
    ): CommunicationLog {
        $attributes = array_merge([
            'channel' => $channel,
            'event' => $meta['event'] ?? null,
            'recipient_type' => $this->morphFor($recipient->type),
            'recipient_id' => $recipient->id,
            'recipient_name' => $recipient->name,
            'recipient_address' => $recipient->addressFor($channel),
            'template_type' => $message['template_type'] ?? null,
            'template_id' => $message['template_id'] ?? null,
            'subject' => $subject,
            'message' => $body,
            'sent_by' => $sentBy,
            'sent_at' => now(),
        ], $overrides);

        // Let the caller (e.g. the scheduled-message command) pin tenant scope.
        if (! empty($meta['school_id'])) {
            $attributes['school_id'] = $meta['school_id'];
        }
        if (! empty($meta['branch_id'])) {
            $attributes['branch_id'] = $meta['branch_id'];
        }

        return CommunicationLog::create($attributes);
    }
}
