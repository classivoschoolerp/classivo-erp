<?php

namespace Classivo\Communication\Filament\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\HasCommunicationNavigation;
use Classivo\Communication\Models\Message;
use Classivo\Communication\Services\CommunicationService;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * One-to-one internal messaging: compose, inbox and sent list with read receipts.
 *
 * @property-read Schema $form
 */
class MessageInbox extends Page implements HasForms
{
    use HasCommunicationNavigation, InteractsWithForms;

    protected static string $navKey = 'inbox';

    protected static ?string $navGroup = null;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?int $navigationSort = 2;

    protected string $view = 'classivo-communication::pages.message-inbox';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function getTitle(): string
    {
        return Lang::t('nav.inbox');
    }

    public static function canAccess(): bool
    {
        return P::can(P::MESSAGES);
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make(Lang::t('inbox.new_message'))->columns(2)->schema([
                Select::make('to_user_id')->label(Lang::t('inbox.to'))->required()->searchable()
                    ->options(fn (): array => static::recipientOptions()),
                TextInput::make('subject')->label(Lang::t('fields.subject'))->maxLength(150),
                Textarea::make('body')->label(Lang::t('inbox.message'))->required()->rows(3)->columnSpanFull(),
            ]),
        ]);
    }

    /**
     * Who the user may message: every other account. The option list also gates
     * the submission: Filament validates a Select against the options it can
     * resolve, so a hand-crafted request naming another id fails validation.
     *
     * @return array<int, string>
     */
    protected static function recipientOptions(): array
    {
        return config('classivo.user_model')::query()
            ->where('id', '!=', auth()->id())
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    public function send(): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->form->getState();

        $message = Message::create([
            'from_user_id' => auth()->id(),
            'to_user_id' => $data['to_user_id'],
            'subject' => $data['subject'] ?? null,
            'body' => $data['body'],
        ]);

        // Never throws: a comms hiccup cannot lose a message that is already saved.
        app(CommunicationService::class)->dispatchChatMessage($message);

        $this->form->fill();

        Notification::make()->success()->title(Lang::t('inbox.sent_ok'))->send();
    }

    public function markRead(int $messageId): void
    {
        abort_unless(static::canAccess(), 403);

        Message::query()->where('to_user_id', auth()->id())->find($messageId)?->markRead();
    }

    /** @return Collection<int, Message> */
    public function inbox(): Collection
    {
        return Message::query()->inbox((int) auth()->id())->with('sender')->latest()->limit(50)->get();
    }

    /** @return Collection<int, Message> */
    public function sent(): Collection
    {
        return Message::query()->sent((int) auth()->id())->with('recipient')->latest()->limit(50)->get();
    }

    public function unreadCount(): int
    {
        return Message::query()->inbox((int) auth()->id())->whereNull('read_at')->count();
    }
}
