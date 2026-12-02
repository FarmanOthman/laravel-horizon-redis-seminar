<?php

namespace App\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessLedgerChunkJob implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * In enterprise architectures, chunking bulk records into small batch jobs
     * prevents PHP memory exhaustion (OOM) and allows workers to scale horizontally.
     */
    public function __construct(
        public string $tenantId,
        public int $chunkIndex,
        public int $recordCount = 250
    ) {
        $this->onQueue('default');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Check if the parent batch was cancelled by an operator in Horizon
        if ($this->batch() && $this->batch()->cancelled()) {
            Log::info("ProcessLedgerChunkJob cancelled via Horizon Batch Control", [
                'tenant' => $this->tenantId,
                'chunk' => $this->chunkIndex
            ]);
            return;
        }

        // Simulate streaming database records in low-memory chunk (0.4s)
        usleep(400000);

        Log::info("ProcessLedgerChunkJob finished chunk {$this->chunkIndex}", [
            'tenant' => $this->tenantId,
            'records' => $this->recordCount,
            'batch_id' => $this->batch()?->id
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
            'batch_chunk',
            'tenant:' . $this->tenantId,
            'chunk:' . $this->chunkIndex,
        ];
    }
}
