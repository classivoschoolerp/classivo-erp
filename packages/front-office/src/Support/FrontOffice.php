<?php

namespace Classivo\FrontOffice\Support;

use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * Small helpers shared by models, services and screens.
 */
class FrontOffice
{
    /** @return class-string<Model> */
    public static function studentModel(): string
    {
        return config('classivo-front-office.student_model');
    }

    /** @return class-string<Model> */
    public static function staffModel(): string
    {
        return config('classivo-front-office.staff_model');
    }

    public static function staffAvailable(): bool
    {
        return class_exists(static::staffModel());
    }

    public static function today(): string
    {
        return now()->toDateString();
    }

    /** Translated label for an option key, e.g. label('enquiry_status', 'won'). */
    public static function label(string $group, ?string $key): string
    {
        if ($key === null || $key === '') {
            return '';
        }

        $path = "classivo-front-office::front-office.options.{$group}.{$key}";
        $text = __($path);

        return $text === $path ? $key : $text;
    }

    /** @return array<string, string> key => translated label */
    public static function options(string $group): array
    {
        $keys = array_keys((array) trans("classivo-front-office::front-office.options.{$group}"));

        return collect($keys)->mapWithKeys(fn (string $k) => [$k => static::label($group, $k)])->all();
    }

    /**
     * Upload field for enquiry / postal attachments and visitor photos: PDF, JPEG or
     * PNG (images only for photos), size
     * capped, stored on the private attachments disk (served by the authorised
     * `classivo-front-office.attachment` route, never from a public URL).
     */
    public static function attachmentUpload(string $name, string $directory, bool $imagesOnly = false): FileUpload
    {
        $types = (array) config('classivo-front-office.attachments.mime_types', ['application/pdf', 'image/jpeg', 'image/png']);
        $extensions = 'pdf,jpg,jpeg,png';

        if ($imagesOnly) {
            $types = array_values(array_intersect($types, ['image/jpeg', 'image/png']));
            $extensions = 'jpg,jpeg,png';
        }

        return FileUpload::make($name)
            ->disk(fn (): string => (string) config('classivo-front-office.attachments.disk', 'local'))
            ->visibility('private')
            ->directory($directory)
            ->acceptedFileTypes($types)
            ->rules(['extensions:'.$extensions])
            ->maxSize((int) config('classivo-front-office.attachments.max_kb', 5120))
            ->downloadable(false)
            ->openable(false);
    }

    /** Table row action that opens a record's attachment through the authorised route. */
    public static function attachmentAction(string $type, string $column = 'attachment_path', string $label = 'attachment'): Action
    {
        return Action::make(str_replace('-', '_', $type))
            ->label(__('classivo-front-office::front-office.fields.'.$label))
            ->icon(Heroicon::OutlinedPaperClip)
            ->visible(fn ($record): bool => filled($record->{$column}))
            ->url(fn ($record): string => route('classivo-front-office.attachment', [$type, $record->getKey()]))
            ->openUrlInNewTab();
    }
}
