<?php

namespace Classivo\Communication\Filament\Pages;

use BackedEnum;
use Classivo\Communication\Communication\AudienceResolver;
use Classivo\Communication\Communication\TemplateRenderer;
use Classivo\Communication\Filament\Concerns\HasCommunicationNavigation;
use Classivo\Communication\Models\EmailTemplate;
use Classivo\Communication\Models\ScheduledMessage;
use Classivo\Communication\Models\SmsTemplate;
use Classivo\Communication\Services\CommunicationService;
use Classivo\Communication\Support\Audience;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Classivo\Students\Models\Student;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Send an email, SMS or WhatsApp message to a group (students, guardians, staff,
 * a class section, a role, a hand-picked list or custom addresses), from a
 * template or free text, now or at a scheduled time. Every send is written to the
 * communication log. SMS and WhatsApp use the configured driver (the log driver
 * unless you register a gateway).
 *
 * @property-read Schema $form
 */
class SendCommunication extends Page implements HasForms
{
    use HasCommunicationNavigation, InteractsWithForms;

    protected static string $navKey = 'send';

    protected static ?string $navGroup = null;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static ?int $navigationSort = 1;

    protected string $view = 'classivo-communication::pages.send-communication';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    // Not named `$preview`: Livewire's $wire proxy resolves a synced property
    // before a same-named method, which would turn wire:click="preview" into a no-op.
    /** @var array<int, array<string, string>> */
    public array $previewRows = [];

    public function getTitle(): string
    {
        return Lang::t('nav.send');
    }

    public static function canAccess(): bool
    {
        return P::can(P::SEND);
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->form->fill([
            'channel' => 'email',
            'audience_type' => 'all_students',
            'recipient_kind' => 'students',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make(Lang::t('send.recipients'))->columns(2)->schema([
                    Select::make('channel')->label(Lang::t('fields.channel'))
                        ->options(['email' => Lang::t('channels.email'), 'sms' => Lang::t('channels.sms'), 'whatsapp' => Lang::t('channels.whatsapp')])
                        ->default('email')->required()->live()
                        ->afterStateUpdated(fn (Set $set) => $set('template_id', null)),
                    Select::make('audience_type')->label(Lang::t('send.send_to'))
                        ->options([
                            'all_students' => Lang::t('audiences.all_students'),
                            'all_guardians' => Lang::t('audiences.all_guardians'),
                            'all_staff' => Lang::t('audiences.all_staff'),
                            'role' => Lang::t('audiences.role'),
                            'class_section' => Lang::t('audiences.class_section'),
                            'students' => Lang::t('audiences.students'),
                            'custom' => Lang::t('audiences.custom'),
                        ])->default('all_students')->required()->live(),
                    Select::make('role')->label(Lang::t('fields.role'))->searchable()
                        ->options(fn (): array => static::roleOptions())
                        ->visible(fn (Get $get): bool => $get('audience_type') === 'role'),
                    Select::make('recipient_kind')->label(Lang::t('send.deliver_to'))
                        ->options(['students' => Lang::t('audiences.kind_students'), 'guardians' => Lang::t('audiences.kind_guardians')])
                        ->default('students')
                        ->visible(fn (Get $get): bool => in_array($get('audience_type'), ['class_section', 'students'], true)),
                    Select::make('class_section_ids')->label(Lang::t('fields.class_sections'))->multiple()->searchable()
                        ->options(fn (): array => Audience::classSectionOptions())
                        ->visible(fn (Get $get): bool => $get('audience_type') === 'class_section'),
                    Select::make('student_ids')->label(Lang::t('fields.students'))->multiple()->searchable()
                        ->options(fn (): array => Student::query()->where('status', 'active')->get()->mapWithKeys(fn (Student $s): array => [$s->id => $s->full_name.' ('.$s->admission_no.')'])->all())
                        ->visible(fn (Get $get): bool => $get('audience_type') === 'students'),
                    Textarea::make('custom')->label(Lang::t('fields.custom_addresses'))->helperText(Lang::t('help.custom_addresses'))->rows(2)->columnSpanFull()
                        ->visible(fn (Get $get): bool => $get('audience_type') === 'custom'),
                ]),
                Section::make(Lang::t('send.compose'))->columns(2)->schema([
                    Select::make('template_id')->label(Lang::t('fields.template'))
                        ->options(fn (Get $get): array => $this->templateOptions($get('channel')))
                        ->placeholder(Lang::t('send.free_text'))->live()
                        ->afterStateUpdated(fn ($state, Get $get, Set $set) => $this->applyTemplate($get('channel'), $state, $set)),
                    TextInput::make('dlt_template_id')->label(Lang::t('fields.dlt_template_id'))
                        ->visible(fn (Get $get): bool => $get('channel') === 'sms'),
                    TextInput::make('subject')->label(Lang::t('fields.subject'))->columnSpanFull()
                        ->visible(fn (Get $get): bool => $get('channel') === 'email')
                        ->required(fn (Get $get): bool => $get('channel') === 'email'),
                    Textarea::make('body')->label(Lang::t('fields.body'))->required()->rows(5)->columnSpanFull()
                        ->helperText(Lang::t('help.shortcodes', ['codes' => '{'.implode('} {', TemplateRenderer::SHORTCODES).'}'])),
                    DateTimePicker::make('scheduled_at')->label(Lang::t('send.schedule_later'))->seconds(false)->minDate(now()),
                ]),
            ]);
    }

    /** @return array<string, string> */
    protected static function roleOptions(): array
    {
        $role = config('permission.models.role');

        return is_string($role) && class_exists($role)
            ? $role::query()->orderBy('name')->pluck('name', 'name')->all()
            : [];
    }

    /** @return array<int, string> */
    private function templateOptions(?string $channel): array
    {
        if ($channel === 'email') {
            return EmailTemplate::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
        }

        return SmsTemplate::query()->where('is_active', true)->where('channel', $channel === 'whatsapp' ? 'whatsapp' : 'sms')->orderBy('name')->pluck('name', 'id')->all();
    }

    private function applyTemplate(?string $channel, mixed $templateId, Set $set): void
    {
        if (! $templateId) {
            return;
        }

        if ($channel === 'email') {
            if ($t = EmailTemplate::find($templateId)) {
                $set('subject', $t->subject);
                $set('body', $t->body);
            }

            return;
        }

        if ($t = SmsTemplate::find($templateId)) {
            $set('body', $t->body);
            $set('dlt_template_id', $t->dlt_template_id);
        }
    }

    /** @return array<string, mixed> */
    public function audienceEnvelope(array $data): array
    {
        $envelope = ['type' => $data['audience_type']];

        return match ($data['audience_type']) {
            'role' => $envelope + ['role' => $data['role'] ?? null],
            'class_section' => $envelope + ['class_section_ids' => $data['class_section_ids'] ?? [], 'recipient_kind' => $data['recipient_kind'] ?? 'students'],
            'students' => $envelope + ['student_ids' => $data['student_ids'] ?? [], 'recipient_kind' => $data['recipient_kind'] ?? 'students'],
            'custom' => $envelope + ['custom' => $data['custom'] ?? ''],
            default => $envelope,
        };
    }

    /** Render the message for the first few resolved recipients. */
    public function preview(): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->form->getState();
        $recipients = app(AudienceResolver::class)->resolve($this->audienceEnvelope($data));
        $renderer = app(TemplateRenderer::class);

        $this->previewRows = $recipients->take(5)->map(fn ($r): array => [
            'name' => $r->name,
            'address' => $r->addressFor($data['channel']) ?? '-',
            'body' => $renderer->render($data['body'] ?? '', $r->shortcodeContext()),
        ])->all();

        Notification::make()->info()->title(Lang::t('send.previewing', ['shown' => count($this->previewRows), 'total' => $recipients->count()]))->send();
    }

    /** Dispatch immediately, or queue for the chosen time. */
    public function send(): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->form->getState();

        if (! empty($data['scheduled_at'])) {
            ScheduledMessage::create([
                'channel' => $data['channel'],
                'audience' => $this->audienceEnvelope($data),
                'template_id' => $data['template_id'] ?? null,
                'subject' => $data['subject'] ?? null,
                'body' => $data['body'] ?? '',
                'scheduled_at' => $data['scheduled_at'],
                'status' => 'pending',
                'created_by' => auth()->id(),
            ]);

            Notification::make()->success()->title(Lang::t('send.scheduled', ['at' => $data['scheduled_at']]))->send();

            return;
        }

        $logs = app(CommunicationService::class)->send(
            $data['channel'],
            $this->audienceEnvelope($data),
            ['subject' => $data['subject'] ?? null, 'body' => $data['body'] ?? ''],
            ['dlt_template_id' => $data['dlt_template_id'] ?? null, 'template_id' => $data['template_id'] ?? null],
        );

        $sent = $logs->where('status', 'sent')->count();

        Notification::make()->success()
            ->title(Lang::t('send.dispatched', ['total' => $logs->count(), 'sent' => $sent, 'failed' => $logs->count() - $sent]))
            ->send();
    }
}
