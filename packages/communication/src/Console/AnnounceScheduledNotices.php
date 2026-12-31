<?php

namespace Classivo\Communication\Console;

use Classivo\Communication\Models\Notice;
use Classivo\Communication\Services\CommunicationService;
use Classivo\Core\Tenancy\CurrentContext;
use Illuminate\Console\Command;
use Throwable;

/**
 * communication:announce-notices. Announces notices whose scheduled publish
 * window has just opened and that were never announced.
 */
class AnnounceScheduledNotices extends Command
{
    protected $signature = 'communication:announce-notices';

    protected $description = 'Announce notices whose scheduled publish window has just opened.';

    public function handle(CommunicationService $service, CurrentContext $context): int
    {
        $due = Notice::query()
            ->whereNull('announced_at')
            ->where('is_published', true)
            ->where(fn ($query) => $query->whereNull('publish_at')->orWhere('publish_at', '<=', now()))
            ->orderBy('id')
            ->get();

        if ($due->isEmpty()) {
            $this->info('No scheduled notices are due to announce.');

            return self::SUCCESS;
        }

        $announced = 0;

        foreach ($due as $notice) {
            // Opened AND closed while nothing ran: a stale notice must not ping as
            // fresh, but leaving announced_at null would re-select it every minute.
            if ($notice->expires_at !== null && $notice->expires_at->isPast()) {
                $notice->forceFill(['announced_at' => now()])->saveQuietly();

                continue;
            }

            // Step into the notice's school so audience resolution reads the right rows.
            $context->setSchoolId($notice->school_id)
                ->setBranchId($notice->branch_id)
                ->setSessionId($notice->session_id)
                ->markResolved(true);

            try {
                $service->dispatchNotice($notice);
                $announced++;
                $this->line("Announced notice #{$notice->id}.");
            } catch (Throwable $e) {
                $this->error("Failed to announce notice #{$notice->id}: {$e->getMessage()}");
            }
        }

        $context->setSchoolId(null)->markResolved(false);

        $this->info("Announced {$announced} scheduled notice(s).");

        return self::SUCCESS;
    }
}
