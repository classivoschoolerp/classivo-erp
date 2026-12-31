<?php

namespace Classivo\Communication\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Shared READER for the {roles, class_section_ids} targeting envelope that
 * notices and calendar events persist in their `audience` JSON column.
 *
 * A row with no envelope (NULL, {} or empty lists) is untargeted, which means
 * school-wide, and stays visible to everyone. Each axis therefore opens on four
 * independent conditions: column NULL, key NULL/absent, key empty, key matches
 * the actor. (On MySQL JSON_LENGTH of an absent key is NULL, not 0, so a lone
 * whereJsonLength(..., 0) would blank the board.)
 */
trait HasAudienceTargeting
{
    /**
     * Narrow a list to the rows an actor is addressed by. Back-office actors
     * should not call this: they see the whole school.
     *
     * $creatorId widens the result with the author's own rows: the author of a
     * broadcast is not in its audience, and a notice that vanishes from its
     * author reads as data loss.
     *
     * @param  array<int, string>  $roleNames  Role names the actor holds ('Public' may be added by the caller).
     * @param  array<int, int>  $classSectionIds  Class sections the actor belongs to or teaches.
     */
    public function scopeVisibleToAudience(Builder $query, array $roleNames, array $classSectionIds, ?int $creatorId = null): Builder
    {
        return $query->where(function (Builder $outer) use ($roleNames, $classSectionIds, $creatorId): void {
            if ($creatorId !== null) {
                $outer->where('created_by', $creatorId);
            }

            $outer->orWhere(function (Builder $addressed) use ($roleNames, $classSectionIds): void {
                $addressed
                    ->where(fn (Builder $gate) => static::audienceGate($gate, 'roles', $roleNames))
                    ->where(fn (Builder $gate) => static::audienceGate($gate, 'class_section_ids', $classSectionIds));
            });
        });
    }

    /**
     * One targeting axis, open unless the row names values on it, and then open
     * only to the actor's own values. Ids match as both int and string because
     * the Filament multi-select posts strings while other writers store ints, and
     * JSON_CONTAINS is type-strict.
     *
     * @param  array<int, mixed>  $values
     */
    protected static function audienceGate(Builder $query, string $key, array $values): void
    {
        $query->whereNull('audience')
            ->orWhereNull("audience->{$key}")
            ->orWhereJsonLength("audience->{$key}", 0);

        foreach ($values as $value) {
            $query->orWhereJsonContains("audience->{$key}", $value);

            if (is_int($value)) {
                $query->orWhereJsonContains("audience->{$key}", (string) $value);
            }
        }
    }

    /** Role names this row targets (empty = everyone). */
    public function audienceRoles(): array
    {
        return array_values(array_filter((array) ($this->audience['roles'] ?? [])));
    }

    /** Class-section ids this row targets (empty = all sections). */
    public function audienceClassSectionIds(): array
    {
        return array_values(array_filter((array) ($this->audience['class_section_ids'] ?? [])));
    }
}
