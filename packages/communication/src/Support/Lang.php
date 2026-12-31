<?php

namespace Classivo\Communication\Support;

/** Short access to the package translations: Lang::t('fields.title'). */
class Lang
{
    /** @param  array<string, mixed>  $replace */
    public static function t(string $key, array $replace = []): string
    {
        return (string) __('classivo-communication::communication.'.$key, $replace);
    }
}
