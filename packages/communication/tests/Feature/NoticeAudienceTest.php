<?php

namespace Classivo\Communication\Tests\Feature;

use Classivo\Communication\Models\Event;
use Classivo\Communication\Models\Notice;
use Classivo\Communication\Tests\TestCase;

class NoticeAudienceTest extends TestCase
{
    private function notice(array $attrs = []): Notice
    {
        static $n = 0;
        $n++;

        return Notice::create(array_merge(['title' => 'Notice '.$n, 'is_published' => true], $attrs));
    }

    private function visibleTitles(array $roles, array $sections, ?int $creator = null): array
    {
        return Notice::query()->published()->visibleToAudience($roles, $sections, $creator)->orderBy('id')->pluck('title')->all();
    }

    public function test_an_untargeted_notice_is_school_wide(): void
    {
        $this->foundation();

        $this->notice(['title' => 'No envelope']);
        $this->notice(['title' => 'Empty envelope', 'audience' => []]);
        $this->notice(['title' => 'Empty lists', 'audience' => ['roles' => [], 'class_section_ids' => []]]);

        $this->assertSame(['No envelope', 'Empty envelope', 'Empty lists'], $this->visibleTitles(['Student'], [$this->sectionA->id]));
    }

    public function test_roles_and_sections_are_independent_axes(): void
    {
        $this->foundation();

        $this->notice(['title' => 'Teachers only', 'audience' => ['roles' => ['Teacher']]]);
        $this->notice(['title' => 'Section A', 'audience' => ['class_section_ids' => [$this->sectionA->id]]]);
        $this->notice(['title' => 'Parents of B', 'audience' => ['roles' => ['Parent / Guardian'], 'class_section_ids' => [$this->sectionB->id]]]);

        $this->assertSame(['Section A'], $this->visibleTitles(['Student'], [$this->sectionA->id]));
        $this->assertSame(['Teachers only', 'Section A'], $this->visibleTitles(['Teacher'], [$this->sectionA->id]));
        $this->assertSame(['Parents of B'], $this->visibleTitles(['Parent / Guardian'], [$this->sectionB->id]));
        $this->assertSame([], $this->visibleTitles(['Student'], []));
    }

    public function test_section_ids_match_as_int_or_string(): void
    {
        $this->foundation();

        $this->notice(['title' => 'Stored as strings', 'audience' => ['class_section_ids' => [(string) $this->sectionA->id]]]);

        $this->assertSame(['Stored as strings'], $this->visibleTitles(['Student'], [$this->sectionA->id]));
    }

    public function test_the_author_keeps_their_own_targeted_notice(): void
    {
        $this->foundation();
        $author = $this->makeUser();

        $this->notice(['title' => 'Mine', 'audience' => ['roles' => ['Parent / Guardian']], 'created_by' => $author->id]);

        $this->assertSame([], $this->visibleTitles(['Teacher'], []));
        $this->assertSame(['Mine'], $this->visibleTitles(['Teacher'], [], $author->id));
        $this->assertSame([], $this->visibleTitles(['Teacher'], [], $author->id + 99));
    }

    public function test_the_publish_window_is_enforced(): void
    {
        $this->foundation();

        $this->notice(['title' => 'Live']);
        $this->notice(['title' => 'Future', 'publish_at' => now()->addDay()]);
        $this->notice(['title' => 'Expired', 'expires_at' => now()->subDay()]);
        $this->notice(['title' => 'Draft', 'is_published' => false]);

        $this->assertSame(['Live'], Notice::query()->published()->pluck('title')->all());
        $this->assertFalse(Notice::query()->where('title', 'Future')->first()->isLiveNow());
        $this->assertTrue(Notice::query()->where('title', 'Live')->first()->isLiveNow());
    }

    public function test_events_share_the_same_audience_reader(): void
    {
        $this->foundation();

        Event::create(['title' => 'PTM', 'start_date' => '2026-12-01', 'type' => 'meeting', 'audience' => ['roles' => ['Parent / Guardian']]]);
        Event::create(['title' => 'Annual day', 'start_date' => '2026-12-10', 'type' => 'event']);

        $this->assertSame(['Annual day'], Event::query()->visibleToAudience(['Student'], [])->pluck('title')->all());
        $this->assertSame(['PTM', 'Annual day'], Event::query()->visibleToAudience(['Parent / Guardian'], [])->orderBy('id')->pluck('title')->all());
    }

    public function test_event_range_and_holidays(): void
    {
        $this->foundation();

        Event::create(['title' => 'Winter break', 'start_date' => '2026-12-24', 'end_date' => '2027-01-02', 'type' => 'holiday']);
        Event::create(['title' => 'Sports day', 'start_date' => '2026-12-05', 'type' => 'event']);

        $this->assertSame(['Winter break'], Event::query()->inRange('2026-12-30', '2026-12-31')->pluck('title')->all());
        $this->assertSame(['Winter break'], Event::query()->holidays()->pluck('title')->all());
        $this->assertTrue(Event::query()->holidays()->first()->isHoliday());
    }
}
