<?php

namespace App\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Laravel\Horizon\Contracts\MetricsRepository;

class SeedHorizonMetricsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'horizon:seed-metrics {--hours=24 : Number of past hours to generate}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Populates Redis with realistic 24-hour historical metrics for Horizon charts';

    /**
     * Execute the console command.
     */
    public function handle(MetricsRepository $metrics): int
    {
        $hours = (int) $this->option('hours');
        $this->info("Seeding {$hours} hours of realistic past metrics for Horizon...");

        $redis = $metrics->connection();
        $now = CarbonImmutable::now();

        // 1. Ensure measured sets are populated without duplicates
        $jobs = [
            'App\Jobs\ProcessVipPaymentJob' => ['base_runtime' => 205, 'base_tp' => 120],
            'App\Jobs\DispatchCustomerNotificationJob' => ['base_runtime' => 410, 'base_tp' => 95],
            'App\Jobs\GenerateComplianceAuditPdfJob' => ['base_runtime' => 1950, 'base_tp' => 20],
            'App\Jobs\SyncThirdPartyErpGatewayJob' => ['base_runtime' => 310, 'base_tp' => 35],
        ];

        $queues = [
            'high' => ['base_runtime' => 200, 'base_wait' => 0.2, 'base_tp' => 125],
            'default' => ['base_runtime' => 380, 'base_wait' => 1.2, 'base_tp' => 130],
            'low' => ['base_runtime' => 1900, 'base_wait' => 4.5, 'base_tp' => 22],
        ];

        // Clean up sets first to remove any mismatched prefix duplicates
        $redis->del('measured_jobs');
        $redis->del('measured_queues');

        $prefix = config('horizon.prefix');

        foreach (array_keys($jobs) as $jobClass) {
            $redis->sadd('measured_jobs', $prefix . 'job:' . $jobClass);
            $redis->del('snapshot:job:' . $jobClass);
        }

        foreach (array_keys($queues) as $queueName) {
            $redis->sadd('measured_queues', $prefix . 'queue:' . $queueName);
            $redis->del('snapshot:queue:' . $queueName);
        }

        // 2. Generate 24 historical data points (1 per hour going backwards)
        for ($i = $hours - 1; $i >= 0; $i--) {
            $pointTime = $now->subHours($i);
            $hourOfDay = (int) $pointTime->format('G'); // 0 to 23
            $timestamp = $pointTime->getTimestamp();

            // Traffic curve multiplier: Peak during enterprise hours 9:00 - 18:00, lower at night
            if ($hourOfDay >= 9 && $hourOfDay <= 18) {
                $multiplier = 1.4 + (sin(($hourOfDay - 9) / 9 * M_PI) * 0.6); // 1.4x to 2.0x
            } elseif ($hourOfDay >= 19 && $hourOfDay <= 23) {
                $multiplier = 0.8 + rand(-10, 15) / 100;
            } else {
                $multiplier = 0.35 + rand(-5, 10) / 100; // Night off-peak
            }

            // Seed Job Snapshots
            foreach ($jobs as $jobClass => $specs) {
                $jitter = (rand(-10, 10) / 100);
                $throughput = max(2, (int) round($specs['base_tp'] * $multiplier * (1 + $jitter)));
                $runtime = max(50, round($specs['base_runtime'] * (1 + ($jitter * 0.5)), 1));

                $snapshotData = json_encode([
                    'throughput' => (string) $throughput,
                    'runtime' => (string) $runtime,
                    'time' => $timestamp,
                ]);

                $redis->zadd('snapshot:job:' . $jobClass, $timestamp, $snapshotData);
            }

            // Seed Queue Snapshots
            foreach ($queues as $queueName => $specs) {
                $jitter = (rand(-10, 10) / 100);
                $throughput = max(5, (int) round($specs['base_tp'] * $multiplier * (1 + $jitter)));
                $runtime = max(50, round($specs['base_runtime'] * (1 + ($jitter * 0.5)), 1));
                $wait = round($specs['base_wait'] * $multiplier * (1 + $jitter), 1);

                $snapshotData = json_encode([
                    'throughput' => (string) $throughput,
                    'runtime' => (string) $runtime,
                    'wait' => $wait,
                    'time' => $timestamp,
                ]);

                $redis->zadd('snapshot:queue:' . $queueName, $timestamp, $snapshotData);
            }
        }

        // Set last snapshot timestamp to now
        $redis->set('last_snapshot_at', $now->getTimestamp());

        $this->info("✓ Successfully injected 24-hour historical trendlines into Horizon!");
        $this->line("Check Metrics now:");
        $this->line("👉 Jobs   : http://127.0.0.1:8000/horizon/metrics/jobs");
        $this->line("👉 Queues : http://127.0.0.1:8000/horizon/metrics/queues");

        return Command::SUCCESS;
    }
}
