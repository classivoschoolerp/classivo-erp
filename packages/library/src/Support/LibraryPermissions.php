<?php

namespace Classivo\Library\Support;

/**
 * Permission names used by the library UI. They are plain Laravel ability
 * strings, so they work with spatie/laravel-permission (create them with
 * LibraryPermissionSeeder and assign to roles) or with your own Gate/policies.
 *
 * Deny by default: a user without the permission cannot see or use the screen.
 * When spatie/laravel-permission is NOT installed, the provider defines each
 * ability as "user has a truthy is_admin attribute" (config
 * `classivo-library.define_gates`); with spatie installed nothing is defined,
 * so only explicitly granted permissions pass.
 */
class LibraryPermissions
{
    public const BOOKS_VIEW = 'library.books.view';

    public const BOOKS_CREATE = 'library.books.create';

    public const BOOKS_UPDATE = 'library.books.update';

    public const BOOKS_DELETE = 'library.books.delete';

    public const BOOKS_IMPORT = 'library.books.import';

    public const CATEGORIES_VIEW = 'library.categories.view';

    public const CATEGORIES_CREATE = 'library.categories.create';

    public const CATEGORIES_UPDATE = 'library.categories.update';

    public const CATEGORIES_DELETE = 'library.categories.delete';

    public const MEMBERS_VIEW = 'library.members.view';

    public const MEMBERS_CREATE = 'library.members.create';

    public const MEMBERS_UPDATE = 'library.members.update';

    public const MEMBERS_DELETE = 'library.members.delete';

    public const FINE_RULES_VIEW = 'library.fine_rules.view';

    public const FINE_RULES_CREATE = 'library.fine_rules.create';

    public const FINE_RULES_UPDATE = 'library.fine_rules.update';

    public const FINE_RULES_DELETE = 'library.fine_rules.delete';

    public const EBOOKS_VIEW = 'library.ebooks.view';

    public const EBOOKS_CREATE = 'library.ebooks.create';

    public const EBOOKS_UPDATE = 'library.ebooks.update';

    public const EBOOKS_DELETE = 'library.ebooks.delete';

    public const ISSUE = 'library.issue';

    public const RETURN = 'library.return';

    public const RENEW = 'library.renew';

    public const MARK_LOST = 'library.mark_lost';

    public const REPORTS_VIEW = 'library.reports.view';

    /** @return list<string> */
    public static function all(): array
    {
        return array_values((new \ReflectionClass(static::class))->getConstants());
    }

    public static function can(string $permission): bool
    {
        return (bool) auth()->user()?->can($permission);
    }

    public static function authorize(string $permission): void
    {
        abort_unless(static::can($permission), 403);
    }
}
