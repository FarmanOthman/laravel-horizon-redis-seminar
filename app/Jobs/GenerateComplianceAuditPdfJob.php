<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateComplianceAuditPdfJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 120;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $companyName,
        public string $fiscalQuarter,
        public int $pageCount = 350
    ) {
        $this->onQueue('low');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Simulate computationally heavy PDF rendering and ledger calculation (1.5s)
        usleep(1500000);

        Log::info("GenerateComplianceAuditPdfJob completed", [
            'company' => $this->companyName,
            'quarter' => $this->fiscalQuarter,
            'pages' => $this->pageCount,
            'queue' => 'low'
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
            'compliance',
            'audit',
            'quarter:' . $this->fiscalQuarter,
            'company:' . str_replace(' ', '_', $this->companyName),
        ];
    }
}
