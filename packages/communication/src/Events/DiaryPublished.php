<?php

namespace Classivo\Communication\Events;

use Classivo\Communication\Models\Diary;
use Illuminate\Foundation\Events\Dispatchable;

/** Fired when a diary entry is sent home (published). */
class DiaryPublished
{
    use Dispatchable;

    public function __construct(public Diary $diary) {}
}
