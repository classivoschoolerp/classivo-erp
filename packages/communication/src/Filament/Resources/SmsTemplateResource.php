<?php

namespace Classivo\Communication\Filament\Resources;

use BackedEnum;
use Classivo\Communication\Communication\TemplateRenderer;
use Classivo\Communication\Filament\Resources\Pages\ManageSmsTemplates;
use Classivo\Communication\Models\NotificationSetting;
use Classivo\Communication\Models\SmsTemplate;
use Classivo\Communication\Support\Lang;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Reusable SMS / WhatsApp templates, with optional DLT ids (India). */
class SmsTemplateResource extends CommunicationResource
{
    protected static string $permissionPrefix = 'communication.sms_templates';

    protected static string $navKey = 'sms_templates';

    protected static ?string $model = SmsTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 31;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label(Lang::t('fields.name'))->required()->maxLength(255),
            Select::make('channel')->label(Lang::t('fields.channel'))->options([
                'sms' => Lang::t('channels.sms'),
                'whatsapp' => Lang::t('channels.whatsapp'),
            ])->default('sms')->required(),
            Select::make('event')->label(Lang::t('fields.trigger_event'))->options(fn (): array => NotificationSetting::eventOptions())->placeholder(Lang::t('fields.none')),
            Toggle::make('is_active')->label(Lang::t('fields.active'))->default(true)->inline(false),
            Textarea::make('body')->label(Lang::t('fields.body'))->required()->rows(4)->columnSpanFull()
                ->helperText(Lang::t('help.shortcodes', ['codes' => '{'.implode('} {', TemplateRenderer::SHORTCODES).'}'])),
            TextInput::make('dlt_template_id')->label(Lang::t('fields.dlt_template_id')),
            TextInput::make('dlt_entity_id')->label(Lang::t('fields.dlt_entity_id')),
            TextInput::make('dlt_sender_id')->label(Lang::t('fields.dlt_sender_id')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(Lang::t('fields.name'))->searchable()->sortable()->weight('medium'),
                TextColumn::make('channel')->label(Lang::t('fields.channel'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Lang::t('channels.'.$state)),
                TextColumn::make('event')->label(Lang::t('fields.trigger_event'))->placeholder('-')
                    ->formatStateUsing(fn (?string $state): string => NotificationSetting::eventOptions()[$state] ?? (string) $state),
                TextColumn::make('body')->label(Lang::t('fields.body'))->limit(50),
                IconColumn::make('is_active')->label(Lang::t('fields.active'))->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return ['index' => ManageSmsTemplates::route('/')];
    }
}
