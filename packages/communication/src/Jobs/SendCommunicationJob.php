<?php

namespace Classivo\Communication\Jobs;

use Classivo\Communication\Communication\ChannelManager;
use Classivo\Communication\Models\CommunicationLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Performs ONE channel send off the request thread. CommunicationService writes
 * the communication_logs row up front (status = queued) and dispatches this job;
 * the job runs the channel and flips the row to sent / failed. With
 * QUEUE_CONNECTION=sync it runs inline, so callers see the final status at once.
 */
class SendCommunicationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @param  array<string, mixed>  $sendMeta */
    public function __construct(
        public int $logId,
        public string $channel,
        public string $to,
        public ?string $subject,
        public string $body,
        public array $sendMeta = [],
    ) {}

    public function handle(ChannelManager $channels): void
    {
        // A queue worker has no request-bound school or branch.
        $log = CommunicationLog::withoutGlobalScopes()->find($this->logId);

        if (! $log) {
            return;
        }

        if (! $channels->supports($this->channel)) {
            $log->forceFill(['status' => 'failed', 'gateway_response' => 'Unsupported channel'])->save();

            return;
        }

        try {
            $result = $channels->channel($this->channel)->send($this->to, $this->subject, $this->body, $this->sendMeta);

            $log->forceFill([
                'status' => $result->status,
                'gateway' => $result->gateway,
                'gateway_response' => $result->response,
                'credits' => $result->credits,
                'sent_at' => now(),
            ])->save();
        } catch (Throwable $e) {
            $log->forceFill(['status' => 'failed', 'gateway_response' => $e->getMessage()])->save();

            throw $e;
        }
    }

    public function failed(Throwable $e): void
    {
        CommunicationLog::withoutGlobalScopes()
            ->whereKey($this->logId)
            ->update(['status' => 'failed', 'gateway_response' => $e->getMessage()]);
    }
}
