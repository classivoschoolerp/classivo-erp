<?php

namespace Classivo\Communication\Filament\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\HasCommunicationNavigation;
use Classivo\Communication\Models\NotificationSetting;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * The event x channel matrix that gates every automatic notification, with a
 * per-event recipients list. Anything not switched on stays off (fail closed).
 */
class NotificationSettings extends Page
{
    use HasCommunicationNavigation;

    protected static string $navKey = 'settings';

    protected static ?string $navGroup = null;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?int $navigationSort = 50;

    protected string $view = 'classivo-communication::pages.notification-settings';

    /** @var array<string, array<string, bool>> matrix[event][channel] = enabled */
    public array $matrix = [];

    /** @var array<string, array<int, string>> recipients[event] = [roles] */
    public array $recipients = [];

    public function getTitle(): string
    {
        return Lang::t('nav.settings');
    }

    public static function canAccess(): bool
    {
        return P::can(P::NOTIFICATION_SETTINGS);
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $existing = NotificationSetting::query()->get()->groupBy('event');

        foreach (NotificationSetting::EVENTS as $event) {
            foreach (NotificationSetting::CHANNELS as $channel) {
                $row = $existing->get($event)?->firstWhere('channel', $channel);
                $this->matrix[$event][$channel] = (bool) ($row?->is_enabled);
            }

            $this->recipients[$event] = (array) ($existing->get($event)?->first()?->recipients ?? []);
        }
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        foreach (NotificationSetting::EVENTS as $event) {
            foreach (NotificationSetting::CHANNELS as $channel) {
                NotificationSetting::updateOrCreate(
                    ['school_id' => current_school_id(), 'event' => $event, 'channel' => $channel],
                    [
                        'is_enabled' => (bool) ($this->matrix[$event][$channel] ?? false),
                        'recipients' => array_values($this->recipients[$event] ?? []),
                    ],
                );
            }
        }

        Notification::make()->success()->title(Lang::t('settings.saved'))->send();
    }

    /** @return array<string, string> */
    public function events(): array
    {
        return NotificationSetting::eventOptions();
    }

    /** @return array<string, string> */
    public function channels(): array
    {
        return collect(NotificationSetting::CHANNELS)->mapWithKeys(fn ($c) => [$c => Lang::t('channels.'.$c)])->all();
    }

    /** @return array<string, string> */
    public function recipientOptions(): array
    {
        return collect(NotificationSetting::RECIPIENTS)->mapWithKeys(fn ($r) => [$r => Lang::t('audience.'.strtolower($r))])->all();
    }
}
