<?php

namespace Classivo\Library\Support;

use Chillerlan\QRCode\Output\QROutputInterface;
use Chillerlan\QRCode\QRCode;
use Chillerlan\QRCode\QROptions;
use Classivo\Core\Support\Preset;
use Illuminate\Support\Facades\Storage;

/**
 * Small helpers shared by the models and Filament classes: configurable model
 * class names, the storage disk, and an optional QR code renderer.
 */
class Library
{
    /** @return class-string */
    public static function studentModel(): string
    {
        return (string) config('classivo-library.student_model');
    }

    /** @return class-string */
    public static function staffModel(): string
    {
        return (string) config('classivo-library.staff_model');
    }

    /** @return class-string */
    public static function userModel(): string
    {
        return (string) config('classivo.user_model', 'App\\Models\\User');
    }

    public static function currency(): string
    {
        return (string) (Preset::get('currency') ?? 'USD');
    }

    public static function disk(): string
    {
        return (string) config('classivo-library.disk', 'public');
    }

    public static function currencySymbol(): string
    {
        return (string) (Preset::get('currency_symbol') ?? '');
    }

    public static function url(?string $path): string
    {
        return $path ? Storage::disk(static::disk())->url($path) : '';
    }

    /** Inline-SVG data-URI QR, or '' when chillerlan/php-qrcode is not installed. */
    public static function qr(string $data): string
    {
        if (! class_exists(QRCode::class)) {
            return '';
        }

        return (new QRCode(new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'imageBase64' => true,
            'svgUseFillAttributes' => false,
            'quietzoneSize' => 2,
        ])))->render($data);
    }
}
