<?php

namespace Classivo\Communication\Communication;

/**
 * Substitutes `{shortcode}` tokens in a template with values from a context map.
 * Unknown tokens are left as they are so a half-configured template stays legible.
 * Matching is case-insensitive.
 */
class TemplateRenderer
{
    /** The shortcodes the compose screen advertises. */
    public const SHORTCODES = [
        'student_name', 'class', 'section', 'roll', 'admission_no',
        'guardian_name', 'staff_name', 'amount', 'due_amount', 'due_date',
        'exam_name', 'school_name', 'login_url', 'username', 'password', 'date',
    ];

    /** @param  array<string, mixed>  $context */
    public function render(?string $template, array $context): string
    {
        if ($template === null || $template === '') {
            return '';
        }

        $normalised = [];
        foreach ($context as $key => $value) {
            $normalised[strtolower((string) $key)] = $value;
        }

        return preg_replace_callback('/\{([a-z0-9_]+)\}/i', function (array $m) use ($normalised): string {
            $key = strtolower($m[1]);

            if (array_key_exists($key, $normalised) && $normalised[$key] !== null) {
                return (string) $normalised[$key];
            }

            return $m[0];
        }, $template) ?? $template;
    }
}
