<?php

namespace Classivo\Communication\Filament\Teacher\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\NoticeBoardPage;
use Classivo\Communication\Models\Notice;
use Classivo\Communication\Services\CommunicationService;
use Classivo\Communication\Support\Actor;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Classivo\Core\Models\ClassSection;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/** Notice board for teachers, plus "send notice" to the parents / students of their own classes. */
class Notices extends NoticeBoardPage
{
    protected static string $navKey = 'teacher_notices';

    protected static string $panelPermission = P::PANEL_TEACHER;

    protected static ?string $slug = 'teacher-notices';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?int $navigationSort = 10;

    protected function audienceRoles(): array
    {
        return ['Teacher', 'Class Teacher'];
    }

    protected function sectionIds(): array
    {
        return Actor::teacherSectionIds();
    }

    public function table(Table $table): Table
    {
        return parent::table($table)->headerActions([
            Action::make('sendNotice')->label(Lang::t('actions.send_notice'))->icon(Heroicon::OutlinedPaperAirplane)
                ->authorize(fn (): bool => P::can('communication.notices.create'))
                ->schema([
                    TextInput::make('title')->label(Lang::t('fields.title'))->required()->maxLength(255),
                    Textarea::make('body')->label(Lang::t('fields.body'))->required()->rows(4),
                    Select::make('class_section_ids')->label(Lang::t('fields.class_sections'))->multiple()->required()
                        ->options(fn (): array => ClassSection::query()->whereIn('id', Actor::teacherSectionIds() ?: [0])->with(['schoolClass', 'section'])->get()->mapWithKeys(fn (ClassSection $c): array => [$c->id => $c->name])->all()),
                    CheckboxList::make('roles')->label(Lang::t('fields.visible_to'))->required()->default(['Parent / Guardian'])
                        ->options(['Parent / Guardian' => Lang::t('audience.parent'), 'Student' => Lang::t('audience.student')])->columns(2),
                ])
                ->action(function (array $data): void {
                    // A teacher can only address the sections they teach.
                    $sections = array_values(array_intersect(array_map('intval', $data['class_section_ids']), Actor::teacherSectionIds()));

                    abort_if($sections === [], 403);

                    $notice = Notice::create([
                        'title' => $data['title'],
                        'body' => $data['body'],
                        'priority' => 'normal',
                        'audience' => ['roles' => array_values($data['roles']), 'class_section_ids' => $sections],
                        'publish_at' => now(),
                        'is_published' => true,
                    ]);

                    app(CommunicationService::class)->dispatchNotice($notice);

                    Notification::make()->success()->title(Lang::t('notices.sent'))->send();
                }),
        ]);
    }
}
