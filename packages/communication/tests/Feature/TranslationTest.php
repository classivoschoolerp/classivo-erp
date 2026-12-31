<?php

namespace Classivo\Communication\Tests\Feature;

use Classivo\Communication\Filament\Resources\HomeworkResource;
use Classivo\Communication\Filament\Resources\NoticeResource;
use Classivo\Communication\Models as M;
use Classivo\Communication\Services\FeedbackService;
use Classivo\Communication\Support\Audience;
use Classivo\Communication\Support\Lang;
use Classivo\Communication\Tests\TestCase;
use Filament\Facades\Filament;
use Illuminate\Validation\ValidationException;

class TranslationTest extends TestCase
{
    private function flatten(array $a, string $p = ''): array
    {
        $o = [];
        foreach ($a as $k => $v) {
            is_array($v) ? $o += $this->flatten($v, $p.$k.'.') : $o[$p.$k] = $v;
        }

        return $o;
    }

    /** @return array<string, string> */
    private function catalogue(string $locale): array
    {
        return $this->flatten(include __DIR__.'/../../lang/'.$locale.'/communication.php');
    }

    public function test_hindi_covers_every_english_key_with_the_same_placeholders(): void
    {
        $en = $this->catalogue('en');
        $hi = $this->catalogue('hi');

        $this->assertSame([], array_diff_key($en, $hi), 'keys missing in Hindi');
        $this->assertSame([], array_diff_key($hi, $en), 'keys missing in English');

        foreach ($en as $key => $text) {
            preg_match_all('/:\w+/', $text, $a);
            preg_match_all('/:\w+/', $hi[$key], $b);
            $this->assertEqualsCanonicalizing($a[0], $b[0], "Placeholders differ for {$key}");
            $this->assertNotSame('', trim($hi[$key]), "Empty Hindi text for {$key}");
        }
    }

    public function test_hindi_is_really_translated(): void
    {
        $en = $this->catalogue('en');
        $hi = $this->catalogue('hi');
        $untranslated = array_keys(array_filter($en, fn ($text, $key) => $text === $hi[$key] && preg_match('/[a-z]{4,}/i', $text) && ! preg_match('/^:|\{|DLT|SMS|WhatsApp/', $text), ARRAY_FILTER_USE_BOTH));

        $this->assertSame([], $untranslated);
    }

    public function test_every_literal_key_used_in_the_code_exists(): void
    {
        $en = $this->catalogue('en');
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(__DIR__.'/../../src'));
        $views = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(__DIR__.'/../../resources'));
        $missing = [];

        foreach ([$files, $views] as $iterator) {
            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }

                $code = file_get_contents($file->getPathname());
                preg_match_all("/(?:Lang::t|\\\$t|\\b__)\\('([a-z_]+(?:\\.[a-z_]+)+)'/", $code, $a);
                preg_match_all('/classivo-communication::communication\\.([a-z_]+(?:\\.[a-z_]+)+)/', $code, $b);

                foreach (array_merge($a[1], $b[1]) as $key) {
                    $key = rtrim($key, '.');

                    // A bare group name is a dynamic prefix ('feedback.category.'.$value); its values are checked elsewhere.
                    $isGroup = collect(array_keys($en))->contains(fn ($k) => str_starts_with($k, $key.'.'));

                    if (! isset($en[$key]) && ! $isGroup) {
                        $missing[$key] = basename($file->getPathname());
                    }
                }
            }
        }

        $this->assertSame([], $missing);
    }

    public function test_every_enumerated_value_has_a_label(): void
    {
        $groups = [
            'priority' => M\Notice::PRIORITIES,
            'event_types' => M\Event::TYPES,
            'diary_types' => M\Diary::TYPES,
            'homework_status' => M\Homework::STATUSES,
            'submission_status' => M\HomeworkSubmission::STATUSES,
            'channels' => array_unique(array_merge(M\CommunicationLog::CHANNELS, M\NotificationSetting::CHANNELS)),
            'log_status' => M\CommunicationLog::STATUSES,
            'scheduled_status' => M\ScheduledMessage::STATUSES,
            'events' => M\NotificationSetting::EVENTS,
            'complaint_status' => M\Complaint::STATUSES,
            'ptm_status' => M\ParentTeacherMeeting::STATUSES,
            'task_categories' => M\Task::CATEGORIES,
            'task_priorities' => M\Task::PRIORITIES,
            'task_status' => M\Task::STATUSES,
            'assignment_status' => M\TaskAssignment::STATUSES,
            'campaign_types' => M\FeedbackCampaign::TYPES,
            'campaign_audiences' => M\FeedbackCampaign::AUDIENCES,
            'campaign_status' => M\FeedbackCampaign::STATUSES,
            'question_types' => M\FeedbackQuestion::TYPES,
            'feedback.status' => M\FeedbackSubmission::STATUSES,
            'feedback.subject' => M\FeedbackSubmission::SUBJECT_TYPES,
            'feedback.category' => M\FeedbackSubmission::CATEGORIES,
            'feedback.submitter' => M\FeedbackSubmission::SUBMITTER_TYPES,
            'feedback.reply_roles' => M\FeedbackReply::ROLES,
            'audience' => array_merge(array_values(Audience::ROLES), array_map('strtolower', M\NotificationSetting::RECIPIENTS)),
        ];

        foreach (['en', 'hi'] as $locale) {
            $catalogue = $this->catalogue($locale);

            foreach ($groups as $group => $values) {
                foreach ($values as $value) {
                    $this->assertArrayHasKey($group.'.'.$value, $catalogue, "{$locale}: {$group}.{$value}");
                }
            }
        }
    }

    public function test_every_registered_screen_has_navigation_and_model_labels(): void
    {
        $panel = Filament::getPanel('admin');
        $en = $this->catalogue('en');

        foreach (array_merge(array_values($panel->getResources()), array_values($panel->getPages())) as $class) {
            if (! str_starts_with($class, 'Classivo\\Communication\\')) {
                continue;
            }

            $this->assertNotSame('', $class::getNavigationLabel(), $class);
            $this->assertArrayHasKey('groups.'.($this->navGroup($class) ?? 'communication'), $en, $class);
        }

        foreach ($panel->getResources() as $resource) {
            if (str_starts_with($resource, 'Classivo\\Communication\\')) {
                $this->assertNotSame('', $resource::getModelLabel());
            }
        }
    }

    private function navGroup(string $class): ?string
    {
        return (new \ReflectionClass($class))->getProperty('navGroup')->getValue();
    }

    public function test_labels_follow_the_locale(): void
    {
        app()->setLocale('hi');

        $this->assertSame('सूचनाएँ', Lang::t('nav.notices'));
        $this->assertSame('सूचनाएँ', NoticeResource::getNavigationLabel());
        $this->assertSame('गृहकार्य', HomeworkResource::getModelLabel());
        $this->assertSame('अत्यावश्यक', M\Notice::priorityOptions()['urgent']);
        $this->assertSame('अनुपस्थिति सूचना', M\NotificationSetting::eventOptions()['absent']);

        app()->setLocale('en');
        $this->assertSame('Notices', Lang::t('nav.notices'));
    }

    public function test_server_side_messages_follow_the_locale(): void
    {
        $this->foundation();
        app()->setLocale('hi');

        try {
            app(FeedbackService::class)->submit(['feedback_campaign_id' => 999]);
            $this->fail('expected a validation error');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('उपलब्ध नहीं', $e->errors()['feedback_campaign_id'][0]);
        }

        $log = new M\CommunicationLog(['status' => 'sent', 'gateway' => 'log']);
        $this->assertStringContainsString('भेजा नहीं गया', $log->statusLabel());
    }
}
