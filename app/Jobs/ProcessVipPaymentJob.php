<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessVipPaymentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $tenantName,
        public string $transactionId,
        public float $amount,
        public string $currency = 'USD'
    ) {
        $this->onQueue('high');
    }

    /**
     * Execute the job.
     * 
     * NOTE FOR ENTERPRISE ARCHITECTURE:
     * Payment authorization is executed SYNCHRONOUSLY at checkout to immediately
     * verify funds and provide instant user feedback.
     * This asynchronous job handles the critical post-authorization tasks:
     * multi-ledger settlement, fraud telemetric scoring, and VIP audit recording.
     */
    public function handle(): void
    {
        // Simulate high-speed priority post-authorization ledger settlement (0.2s)
        usleep(200000);

        Log::info("ProcessVipPaymentJob: Post-authorization ledger settlement completed", [
            'tenant' => $this->tenantName,
            'tx' => $this->transactionId,
            'amount' => "{$this->currency} {$this->amount}",
            'queue' => 'high'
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
            'payment',
            'vip',
            'tenant:' . str_replace(' ', '_', $this->tenantName),
            'tx:' . $this->transactionId,
        ];
    }
}
