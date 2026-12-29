<?php

namespace Classivo\OnlineExams\Support;

use Illuminate\Support\Facades\Gate;

/**
 * Ability check used by every resource, page and action. Always goes through the Gate;
 * OnlineExamsServiceProvider registers a deny-by-default Gate that checks the
 * spatie/laravel-permission permission of the same name, unless the host app defined its
 * own Gate for the ability.
 */
class Authorize
{
    public static function can(string $key): bool
    {
        $ability = (string) config("classivo-online-exams.abilities.{$key}", '');

        return $ability !== '' && Gate::allows($ability);
    }
}
