<?php

namespace Classivo\FrontOffice\Filament\Resources\ContactEnquiries;

use BackedEnum;
use Classivo\FrontOffice\Filament\Concerns\FrontOfficeNavigation;
use Classivo\FrontOffice\Filament\Resources\ContactEnquiries\Pages\ManageContactEnquiries;
use Classivo\FrontOffice\Filament\Resources\FrontOfficeResource as Resource;
use Classivo\FrontOffice\Models\ContactEnquiry;
use Classivo\FrontOffice\Support\FrontOffice;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Contact inbox: messages from the public contact form.
 */
class ContactEnquiryResource extends Resource
{
    use FrontOfficeNavigation;

    protected static string $navKey = 'contact_enquiries';

    protected static string $permissionPrefix = 'front_office.contact_enquiries';

    protected static ?string $model = ContactEnquiry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?int $navigationSort = 70;

    public static function form(Schema $schema): Schema
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);

        return $schema->columns(2)->components([
            TextInput::make('name')->label($f('name'))->required()->maxLength(150),
            TextInput::make('email')->label($f('email'))->email()->maxLength(150),
            TextInput::make('phone')->label($f('phone'))->tel()->maxLength(60),
            TextInput::make('subject')->label($f('subject'))->maxLength(200),
            Textarea::make('message')->label($f('message'))->rows(4)->required()->columnSpanFull(),
            Select::make('status')->label($f('status'))->options(FrontOffice::options('contact_status'))->default('new')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);

        return $table
            ->columns([
                TextColumn::make('created_at')->label($f('received_at'))->dateTime()->sortable(),
                TextColumn::make('name')->label($f('name'))->searchable(),
                TextColumn::make('subject')->label($f('subject'))->searchable()->limit(40)->placeholder('-'),
                TextColumn::make('message')->label($f('message'))->limit(60),
                TextColumn::make('status')->label($f('status'))->badge()
                    ->formatStateUsing(fn (string $state) => FrontOffice::label('contact_status', $state))
                    ->color(fn (string $state) => ContactEnquiry::STATUS_COLORS[$state] ?? 'gray'),
            ])
            ->filters([SelectFilter::make('status')->label($f('status'))->options(FrontOffice::options('contact_status'))])
            ->recordActions([
                Action::make('mark_read')
                    ->label(__('classivo-front-office::front-office.actions.mark_read'))
                    ->visible(fn (ContactEnquiry $r) => $r->status === 'new' && static::canEdit($r))
                    ->action(fn (ContactEnquiry $r) => static::canEdit($r) ? $r->update(['status' => 'read']) : abort(403)),
                Action::make('mark_replied')
                    ->label(__('classivo-front-office::front-office.actions.mark_replied'))
                    ->visible(fn (ContactEnquiry $r) => $r->status !== 'replied' && static::canEdit($r))
                    ->action(fn (ContactEnquiry $r) => static::canEdit($r) ? $r->update(['status' => 'replied']) : abort(403)),
                DeleteAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageContactEnquiries::route('/')];
    }
}
