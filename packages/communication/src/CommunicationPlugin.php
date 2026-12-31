<?php

namespace Classivo\Communication;

use Classivo\Communication\Filament\Pages\FeedbackReports;
use Classivo\Communication\Filament\Pages\HomeworkReport;
use Classivo\Communication\Filament\Pages\MessageInbox;
use Classivo\Communication\Filament\Pages\NotificationSettings;
use Classivo\Communication\Filament\Pages\SendCommunication;
use Classivo\Communication\Filament\Pages\WorkAllocationDashboard;
use Classivo\Communication\Filament\Resources\CommunicationLogResource;
use Classivo\Communication\Filament\Resources\ComplaintResource;
use Classivo\Communication\Filament\Resources\ComplaintTypeResource;
use Classivo\Communication\Filament\Resources\DiaryResource;
use Classivo\Communication\Filament\Resources\EmailTemplateResource;
use Classivo\Communication\Filament\Resources\EventResource;
use Classivo\Communication\Filament\Resources\FeedbackCampaignResource;
use Classivo\Communication\Filament\Resources\FeedbackSubmissionResource;
use Classivo\Communication\Filament\Resources\HomeworkResource;
use Classivo\Communication\Filament\Resources\HomeworkSubmissionResource;
use Classivo\Communication\Filament\Resources\NoticeResource;
use Classivo\Communication\Filament\Resources\ParentTeacherMeetingResource;
use Classivo\Communication\Filament\Resources\ScheduledMessageResource;
use Classivo\Communication\Filament\Resources\SmsTemplateResource;
use Classivo\Communication\Filament\Resources\TaskResource;
use Filament\Contracts\Plugin;
use Filament\Panel;

/**
 * Admin panel plugin: notices, events, templates, send message, inbox, logs,
 * diary, homework, feedback, complaints, parent-teacher meetings and work allocation.
 *
 *     $panel->plugin(\Classivo\Communication\CommunicationPlugin::make())
 */
class CommunicationPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'classivo-communication';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->resources([
                NoticeResource::class,
                EventResource::class,
                EmailTemplateResource::class,
                SmsTemplateResource::class,
                ScheduledMessageResource::class,
                CommunicationLogResource::class,
                DiaryResource::class,
                HomeworkResource::class,
                HomeworkSubmissionResource::class,
                FeedbackCampaignResource::class,
                FeedbackSubmissionResource::class,
                ComplaintResource::class,
                ComplaintTypeResource::class,
                ParentTeacherMeetingResource::class,
                TaskResource::class,
            ])
            ->pages([
                SendCommunication::class,
                MessageInbox::class,
                NotificationSettings::class,
                WorkAllocationDashboard::class,
                HomeworkReport::class,
                FeedbackReports::class,
            ]);
    }

    public function boot(Panel $panel): void {}
}
