<?php

namespace Classivo\OnlineExams\Console;

use Classivo\OnlineExams\Services\OnlineExamService;
use Illuminate\Console\Command;

class AutoSubmitExpiredAttempts extends Command
{
    protected $signature = 'online-exams:auto-submit';

    protected $description = 'Submit and grade every in-progress online exam attempt whose time has run out';

    public function handle(OnlineExamService $service): int
    {
        $count = $service->autoSubmitExpired();

        $this->info("Auto-submitted {$count} expired attempt(s).");

        return self::SUCCESS;
    }
}
