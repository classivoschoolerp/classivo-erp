<?php

namespace Classivo\OnlineExams\Database\Seeders;

use Classivo\OnlineExams\Models\QuestionLevel;
use Illuminate\Database\Seeder;

/** Seeds Easy / Medium / Hard question levels for the current school, branch and session. */
class OnlineExamsDefaultsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Easy', 'Medium', 'Hard'] as $i => $name) {
            QuestionLevel::firstOrCreate(['name' => $name], ['order' => $i + 1, 'status' => true]);
        }
    }
}
