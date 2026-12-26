<?php

namespace Classivo\FrontOffice\Services;

use Classivo\FrontOffice\Models\Invitee;
use Classivo\FrontOffice\Models\InviteeEvent;
use Illuminate\Database\Eloquent\Model;

/**
 * Bulk-adds invitees to an event from guardians, staff or alumni. Each source maps to
 * a model class in `classivo-front-office.invitee_sources`; a source whose class is not
 * installed is unavailable. A person already on the list from the same source is skipped,
 * so running it twice never duplicates guests.
 */
class InviteeImportService
{
    /** Default invitee category for each source. */
    private const CATEGORY = ['guardian' => 'parent', 'staff' => 'staff', 'alumni' => 'alumni'];

    /** @return list<string> sources whose model class exists */
    public function availableSources(): array
    {
        return collect(config('classivo-front-office.invitee_sources', []))
            ->filter(fn ($class) => is_string($class) && class_exists($class))
            ->keys()->all();
    }

    public function isAvailable(string $source): bool
    {
        return in_array($source, $this->availableSources(), true);
    }

    /**
     * @param  list<int>|null  $ids  limit to these records; null = everyone in the source
     * @return array{added:int, skipped:int}
     */
    public function addFromSource(InviteeEvent $event, string $source, ?array $ids = null): array
    {
        if (! $this->isAvailable($source)) {
            return ['added' => 0, 'skipped' => 0];
        }

        $class = config("classivo-front-office.invitee_sources.{$source}");
        $existing = Invitee::query()->where('invitee_event_id', $event->id)->where('source', $source)
            ->pluck('linked_id')->all();
        $existing = array_flip($existing);

        $added = $skipped = 0;

        $class::query()
            ->when($ids !== null, fn ($q) => $q->whereKey($ids))
            ->each(function (Model $person) use ($event, $source, &$existing, &$added, &$skipped): void {
                $name = $this->nameOf($person);

                if ($name === '' || isset($existing[$person->getKey()])) {
                    $skipped++;

                    return;
                }

                Invitee::create([
                    'invitee_event_id' => $event->id,
                    'name' => $name,
                    'category' => self::CATEGORY[$source] ?? 'other',
                    'phone' => $person->phone ?? $person->mobile ?? null,
                    'email' => $person->email ?? null,
                    'source' => $source,
                    'linked_id' => $person->getKey(),
                ]);

                $existing[$person->getKey()] = true;
                $added++;
            });

        return ['added' => $added, 'skipped' => $skipped];
    }

    private function nameOf(Model $person): string
    {
        $name = $person->full_name
            ?? $person->name
            ?? trim(($person->first_name ?? '').' '.($person->last_name ?? ''));

        return trim((string) $name);
    }
}
