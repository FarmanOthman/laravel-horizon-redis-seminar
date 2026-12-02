<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class DispatchCustomerNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $recipientEmail,
        public string $notificationType,
        public string $referenceNumber
    ) {
        $this->onQueue('default');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Simulate email/SMS gateway network latency (0.4s)
        usleep(400000);

        Log::info("DispatchCustomerNotificationJob completed", [
            'recipient' => $this->recipientEmail,
            'type' => $this->notificationType,
            'reference' => $this->referenceNumber,
            'queue' => 'default'
        ]);
    }

    /**
     * Get the tags that should be assigned to the job in Horizon.
     *
     * @return array<int, string>
     */
    public function tags(): array
    {
        return [
            'notification',
            'channel:' . $this->notificationType,
            'ref:' . $this->referenceNumber,
        ];
    }
}
