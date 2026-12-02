<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class HeartbeatTelemetryPingJob implements ShouldQueue
{
    use Queueable;

    public string $source;
    public int $timestamp;

    /**
     * Create a new job instance.
     */
    public function __construct(string $source = 'system_monitor')
    {
        $this->source = $source;
        $this->timestamp = time();
        $this->onQueue('default');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // High-frequency telemetry ping: lightweight heartbeat
        usleep(40000); // 40ms
    }

    /**
     * Get the tags that should be assigned to the job.
     *
     * @return array<int, string>
     */
    public function tags(): array
    {
        return ['heartbeat', 'telemetry', 'source:' . $this->source];
    }
}
