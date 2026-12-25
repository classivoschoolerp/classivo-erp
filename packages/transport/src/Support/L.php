<?php

namespace Classivo\Transport\Support;

/**
 * Short translation helpers for the transport UI (lang/*\/transport.php).
 */
class L
{
    public static function f(string $key): string
    {
        return __('transport::transport.fields.'.str_replace('.', '_', $key));
    }

    public static function s(string $key): string
    {
        return __('transport::transport.sections.'.$key);
    }

    public static function t(string $key, array $replace = []): string
    {
        return __('transport::transport.'.$key, $replace);
    }

    /** @param  array<string, string>  $map  value => english label constant */
    public static function options(string $group, array $map): array
    {
        $out = [];

        foreach (array_keys($map) as $value) {
            $out[$value] = __("transport::transport.{$group}.{$value}");
        }

        return $out;
    }
}
