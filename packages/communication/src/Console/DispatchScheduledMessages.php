<?php

namespace Classivo\Communication\Console;

use Classivo\Communication\Models\ScheduledMessage;
use Classivo\Communication\Services\CommunicationService;
use Illuminate\Console\Command;
use Throwable;

/**
 * communication:dispatch-scheduled. Sends every `pending` scheduled_messages row
 * whose scheduled_at has arrived, then marks it sent (or failed). Runs across
 * schools (the console context is unscoped); each row's own school_id and
 * branch_id are pinned onto its communication_logs.
 */
class DispatchScheduledMessages extends Command
{
    protected $signature = 'communication:dispatch-scheduled';

    protected $description = 'Dispatch scheduled messages whose time has come.';

    public function handle(CommunicationService $service): int
    {
        $due = ScheduledMessage::query()->due()->get();

        if ($due->isEmpty()) {
            $this->info('No scheduled messages are due.');

            return self::SUCCESS;
        }

        $sent = 0;

        foreach ($due as $message) {
            $message->forceFill(['status' => 'processing'])->save();

            try {
                $logs = $service->send(
                    $message->channel,
                    (array) $message->audience,
                    [
                        'subject' => $message->subject,
                        'body' => $message->body,
                        'template_type' => $message->template_type,
                        'template_id' => $message->template_id,
                    ],
                    [
                        'sent_by' => $message->created_by,
                        'school_id' => $message->school_id,
                        'branch_id' => $message->branch_id,
                    ],
                );

                $message->forceFill([
                    'status' => 'sent',
                    'sent_at' => now(),
                    'dispatched_count' => $logs->count(),
                ])->save();

                $sent++;
                $this->line("Dispatched #{$message->id} to {$logs->count()} recipient(s).");
            } catch (Throwable $e) {
                $message->forceFill(['status' => 'failed'])->save();
                $this->error("Failed #{$message->id}: {$e->getMessage()}");
            }
        }

        $this->info("Dispatched {$sent} scheduled message(s).");

        return self::SUCCESS;
    }
}
