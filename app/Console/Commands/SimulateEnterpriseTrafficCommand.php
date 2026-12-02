<?php

namespace App\Console\Commands;

use App\Jobs\DispatchCustomerNotificationJob;
use App\Jobs\GenerateComplianceAuditPdfJob;
use App\Jobs\ProcessVipPaymentJob;
use App\Jobs\SyncThirdPartyErpGatewayJob;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SimulateEnterpriseTrafficCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'enterprise:simulate 
                            {--type=mixed : Type of simulation: mixed, vip, heavy, fail, spike} 
                            {--count=15 : Number of jobs to dispatch}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dispatches enterprise jobs to Redis queues to showcase Laravel Horizon features';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $type = $this->option('type');
        $count = (int) $this->option('count');

        $this->info("==================================================================");
        $this->info("   ISA Seminar: Laravel Horizon Enterprise Queue Simulation");
        $this->info("==================================================================");
        $this->info("Scenario Mode : [{$type}] | Total Jobs: [{$count}]");
        $this->line("");

        switch ($type) {
            case 'vip':
                $this->dispatchVipPayments($count);
                break;

            case 'heavy':
                $this->dispatchHeavyReports($count);
                break;

            case 'fail':
                $this->dispatchFailingJobs($count);
                break;

            case 'spike':
                $this->dispatchTrafficSpike(max($count, 50));
                break;

            case 'mixed':
            default:
                $this->dispatchMixedTraffic($count);
                break;
        }

        $this->newLine();
        $this->info("All jobs queued successfully into Redis!");
        $this->comment("Open the Laravel Horizon dashboard to watch real-time processing:");
        $this->line("👉  http://127.0.0.1:8000/horizon");
        $this->line("");

        return Command::SUCCESS;
    }

    protected function dispatchVipPayments(int $count): void
    {
        $bar = $this->output->createProgressBar($count);
        $tenants = ['JP Morgan Chase', 'Acme FinTech Corp', 'Global Logistics Ltd', 'Apollo Healthcare'];

        for ($i = 1; $i <= $count; $i++) {
            $tenant = $tenants[array_rand($tenants)];
            $txId = 'TX-' . strtoupper(Str::random(8));
            $amount = rand(5000, 250000) / 100;

            ProcessVipPaymentJob::dispatch($tenant, $txId, $amount);
            $bar->advance();
            usleep(20000);
        }

        $bar->finish();
        $this->line(" [High Priority VIP Post-Auth Settlement Dispatched (Auth was synchronous)]");
    }

    protected function dispatchHeavyReports(int $count): void
    {
        $bar = $this->output->createProgressBar($count);
        $companies = ['OmniCorp Global', 'Cyberdyne Systems', 'Wayne Enterprises', 'Stark Industries'];
        $quarters = ['Q1-2026', 'Q2-2026', 'Q3-2026', 'Q4-2026'];

        for ($i = 1; $i <= $count; $i++) {
            $company = $companies[array_rand($companies)];
            $quarter = $quarters[array_rand($quarters)];
            $pages = rand(200, 800);

            GenerateComplianceAuditPdfJob::dispatch($company, $quarter, $pages);
            $bar->advance();
            usleep(20000);
        }

        $bar->finish();
        $this->line(" [Low Priority Heavy PDF Jobs Dispatched (Isolated to prevent Head-of-Line Blocking)]");
    }

    protected function dispatchFailingJobs(int $count): void
    {
        $bar = $this->output->createProgressBar($count);
        $systems = ['SAP S/4HANA', 'Oracle NetSuite', 'Salesforce Financial Cloud'];

        for ($i = 1; $i <= $count; $i++) {
            $system = $systems[array_rand($systems)];
            $batchId = 'ERP-SYNC-' . rand(1000, 9999);

            SyncThirdPartyErpGatewayJob::dispatch($system, $batchId, true);
            $bar->advance();
            usleep(20000);
        }

        $bar->finish();
        $this->line(" [Failing ERP Jobs Dispatched with Idempotency Keys -> Inspect & retry in /horizon/failed]");
    }

    protected function dispatchTrafficSpike(int $count): void
    {
        $this->warn("Simulating traffic spike to trigger Horizon Auto-Balancing (within 1-8 supervisor process bounds)...");
        $bar = $this->output->createProgressBar($count);

        for ($i = 1; $i <= $count; $i++) {
            $rand = rand(1, 10);
            if ($rand <= 5) {
                // 50% VIP Instant Payments (High Queue)
                ProcessVipPaymentJob::dispatch('Spike Client #' . $i, 'SPK-TX-' . $i, rand(100, 1500));
            } elseif ($rand <= 8) {
                // 30% Notifications (Default Queue)
                DispatchCustomerNotificationJob::dispatch('customer' . $i . '@enterprise.org', 'OrderReceipt', 'INV-' . $i);
            } else {
                // 20% Heavy Reports (Low Queue)
                GenerateComplianceAuditPdfJob::dispatch('Spike Partner #' . $i, 'Q1-2026', 150);
            }
            $bar->advance();
            usleep(15000);
        }

        $bar->finish();
        $this->line(" [Traffic Spike Dispatched]");
    }

    protected function dispatchMixedTraffic(int $count): void
    {
        $bar = $this->output->createProgressBar($count);

        for ($i = 1; $i <= $count; $i++) {
            // High priority
            ProcessVipPaymentJob::dispatch('Bank Group ' . chr(65 + ($i % 5)), 'TX-' . rand(10000, 99999), rand(1000, 50000));
            
            // Default priority
            DispatchCustomerNotificationJob::dispatch('user' . $i . '@company.com', 'WireConfirmation', 'REF-' . rand(100, 999));
            
            // Low priority
            if ($i % 3 === 0) {
                GenerateComplianceAuditPdfJob::dispatch('Enterprise Client #' . $i, '2026-Annual', 300);
            }

            // Failing job to show in failed list
            if ($i === 1 || $i === (int)($count / 2)) {
                SyncThirdPartyErpGatewayJob::dispatch('SAP Financial Cloud', 'BATCH-' . rand(100, 999), true);
            }

            $bar->advance();
            usleep(20000);
        }

        $bar->finish();
        $this->line(" [Balanced Enterprise Multi-Queue Traffic Dispatched]");
    }
}
