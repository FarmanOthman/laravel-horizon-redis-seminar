<?php

namespace App\Jobs;

use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncThirdPartyErpGatewayJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Set max retries.
     */
    public int $tries = 3;

    /**
     * Backoff between retries in seconds.
     */
    public array $backoff = [5, 15, 30];

    /**
     * Idempotency key to prevent duplicate processing on retries.
     */
    public string $idempotencyKey;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $partnerSystem,
        public string $syncBatchId,
        public bool $simulateFailure = true
    ) {
        $this->onQueue('default');
        // In enterprise applications, every job that interacts with external APIs
        // must use an idempotency key to prevent double-charging or duplicate entries on retry.
        $this->idempotencyKey = 'IDEMP-' . md5($partnerSystem . '-' . $syncBatchId);
    }

    /**
     * Execute the job.
     *
     * @throws Exception
     */
    public function handle(): void
    {
        usleep(300000);

        if ($this->simulateFailure) {
            Log::warning("SyncThirdPartyErpGatewayJob failed on attempt {$this->attempts()}", [
                'system' => $this->partnerSystem,
                'batch' => $this->syncBatchId,
                'idempotency_key' => $this->idempotencyKey,
            ]);

            throw new \RuntimeException(
                "ERP Integration Endpoint [{$this->partnerSystem}] rejected batch #{$this->syncBatchId}: " .
                "HTTP 503 Service Unavailable (Upstream API Rate-Limit Throttled or TLS Handshake Timeout)."
            );
        }

        Log::info("SyncThirdPartyErpGatewayJob successfully synchronized with idempotency protection", [
            'system' => $this->partnerSystem,
            'batch' => $this->syncBatchId,
            'idempotency_key' => $this->idempotencyKey,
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
            'erp_sync',
            'partner:' . str_replace(' ', '_', $this->partnerSystem),
            'batch:' . $this->syncBatchId,
            'idemp:' . substr($this->idempotencyKey, 6, 8),
            $this->simulateFailure ? 'status:simulated_failure' : 'status:normal',
        ];
    }
}
