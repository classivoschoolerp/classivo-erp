<?php

namespace Classivo\OnlineExams\Support;

/** Translation shortcut for the package's single language file. */
class L
{
    /** @param  array<string, mixed>  $replace */
    public static function t(string $key, array $replace = []): string
    {
        return __("classivo-online-exams::online-exams.{$key}", $replace);
    }
}
