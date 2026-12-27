<?php

namespace Classivo\Hostel\Support;

use Illuminate\Database\Eloquent\Model;

class Hostel
{
    /** @return class-string<Model> */
    public static function studentModel(): string
    {
        return config('classivo-hostel.student_model');
    }

    public static function label(string $group, ?string $key): string
    {
        if ($key === null || $key === '') {
            return '';
        }

        $path = "classivo-hostel::hostel.options.{$group}.{$key}";
        $text = __($path);

        return $text === $path ? $key : $text;
    }

    /** @return array<string, string> key => translated label */
    public static function options(string $group): array
    {
        $keys = array_keys((array) trans("classivo-hostel::hostel.options.{$group}"));

        return collect($keys)->mapWithKeys(fn (string $k) => [$k => static::label($group, $k)])->all();
    }
}
