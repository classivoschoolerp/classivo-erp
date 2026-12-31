<?php

namespace Classivo\Communication\Filament\Teacher\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\SelfServicePage;
use Classivo\Communication\Models\Diary;
use Classivo\Communication\Services\DiaryAudienceResolver;
use Classivo\Communication\Services\DiaryNotifier;
use Classivo\Communication\Support\Actor;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Classivo\Core\Models\ClassSection;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Diary entries a teacher wrote for their classes: publish them and chase acknowledgements. */
class MyDiary extends SelfServicePage
{
    protected static string $navKey = 'teacher_diary';

    protected static string $panelPermission = P::PANEL_TEACHER;

    protected static ?string $slug = 'teacher-diary';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 25;

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Diary::query()->where('created_by', auth()->id()))
            ->headerActions([
                Action::make('write')->label(Lang::t('actions.write_diary'))->icon(Heroicon::OutlinedPlus)
                    ->authorize(fn (): bool => P::can('diary.create'))
                    ->schema([
                        Select::make('type')->label(Lang::t('fields.type'))->options(fn (): array => Diary::typeOptions())->default('classwork')->required(),
                        TextInput::make('title')->label(Lang::t('fields.title'))->required()->maxLength(255),
                        Textarea::make('content')->label(Lang::t('fields.content'))->rows(3),
                        DatePicker::make('date')->label(Lang::t('fields.date'))->default(now())->required(),
                        Select::make('class_section_id')->label(Lang::t('fields.class_section'))->required()
                            ->options(fn (): array => ClassSection::query()->whereIn('id', Actor::teacherSectionIds() ?: [0])->with(['schoolClass', 'section'])->get()->mapWithKeys(fn (ClassSection $c): array => [$c->id => $c->name])->all()),
                        Toggle::make('requires_acknowledgement')->label(Lang::t('fields.requires_acknowledgement')),
                    ])
                    ->action(function (array $data): void {
                        // A teacher can only write to a section they teach.
                        abort_unless(in_array((int) $data['class_section_id'], Actor::teacherSectionIds(), true), 403);

                        Diary::create($data);

                        Notification::make()->success()->title(Lang::t('diary.saved'))->send();
                    }),
            ])
            ->columns([
                TextColumn::make('date')->label(Lang::t('fields.date'))->date()->sortable(),
                TextColumn::make('type')->label(Lang::t('fields.type'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Diary::typeOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => Diary::TYPE_COLORS[$state] ?? 'gray'),
                TextColumn::make('title')->label(Lang::t('fields.title'))->weight('medium')->limit(50),
                TextColumn::make('state')->label(Lang::t('fields.status'))
                    ->state(fn (Diary $r): string => $r->isPublished() ? Lang::t('fields.published') : Lang::t('fields.draft')),
                TextColumn::make('acknowledged')->label(Lang::t('fields.acknowledged'))
                    ->state(function (Diary $r): string {
                        if (! $r->requires_acknowledgement || ! $r->isPublished()) {
                            return '-';
                        }
                        $s = app(DiaryAudienceResolver::class)->summary($r);

                        return $s['acknowledged'].' / '.$s['audience'];
                    }),
            ])
            ->recordActions([
                Action::make('publish')->label(Lang::t('actions.publish'))->icon(Heroicon::OutlinedPaperAirplane)
                    ->visible(fn (Diary $r): bool => ! $r->isPublished())
                    ->authorize(fn (): bool => P::can(P::DIARY_PUBLISH))
                    ->requiresConfirmation()
                    ->action(fn (Diary $r) => $r->publish()),
                Action::make('remind')->label(Lang::t('actions.remind'))->icon(Heroicon::OutlinedBell)
                    ->visible(fn (Diary $r): bool => $r->isPublished() && $r->requires_acknowledgement)
                    ->authorize(fn (): bool => P::can(P::DIARY_REMIND))
                    ->requiresConfirmation()
                    ->action(function (Diary $r): void {
                        Notification::make()->success()->title(Lang::t('diary.reminded', ['count' => app(DiaryNotifier::class)->remind($r)->count()]))->send();
                    }),
            ])
            ->defaultSort('id', 'desc');
    }
}
