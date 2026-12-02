<?php

namespace App\Http\Controllers;

use App\Jobs\DispatchCustomerNotificationJob;
use App\Jobs\GenerateComplianceAuditPdfJob;
use App\Jobs\HeartbeatTelemetryPingJob;
use App\Jobs\ProcessLedgerChunkJob;
use App\Jobs\ProcessVipPaymentJob;
use App\Jobs\SyncThirdPartyErpGatewayJob;
use Illuminate\Bus\Batch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Horizon\Contracts\MasterSupervisorRepository;

class HorizonDemoController extends Controller
{
    /**
     * Display the demo control panel.
     */
    public function index(MasterSupervisorRepository $masters): View
    {
        $redisStatus = 'Connected';
        try {
            Redis::connection()->ping();
        } catch (\Throwable $e) {
            $redisStatus = 'Offline';
        }

        $horizonMasterCount = count($masters->all());
        $counts = $this->getQueueCounts();

        return view('demo', [
            'redisStatus' => $redisStatus,
            'horizonMasterCount' => $horizonMasterCount,
            'highCount' => $counts['high'],
            'defaultCount' => $counts['default'],
            'lowCount' => $counts['low'],
        ]);
    }

    /**
     * Dispatch single or batch simulated enterprise jobs.
     */
    public function dispatchJobs(Request $request): JsonResponse|RedirectResponse
    {
        $action = $request->input('action', 'mixed');
        $message = '';
        $type = 'success';

        switch ($action) {
            case 'vip':
                $tenants = ['JP Morgan Chase', 'Acme FinTech', 'Global Logistics', 'Apollo Health'];
                for ($i = 0; $i < 5; $i++) {
                    $tenant = $tenants[array_rand($tenants)];
                    $txId = 'TX-' . strtoupper(Str::random(8));
                    ProcessVipPaymentJob::dispatch($tenant, $txId, rand(5000, 250000) / 100);
                }
                $message = 'Queued 5 VIP Settlement jobs to [high]';
                break;

            case 'heavy':
                $companies = ['OmniCorp', 'Cyberdyne', 'Wayne Enterprises', 'Stark Industries'];
                for ($i = 0; $i < 3; $i++) {
                    $company = $companies[array_rand($companies)];
                    GenerateComplianceAuditPdfJob::dispatch($company, 'Q1-2026', rand(250, 600));
                }
                $message = 'Queued 3 Compliance PDF jobs to [low]';
                break;

            case 'fail':
                $systems = ['SAP S/4HANA', 'Oracle NetSuite', 'Salesforce Cloud'];
                for ($i = 0; $i < 2; $i++) {
                    $system = $systems[array_rand($systems)];
                    $batchId = 'ERP-SYNC-' . rand(1000, 9999);
                    SyncThirdPartyErpGatewayJob::dispatch($system, $batchId, true);
                }
                $type = 'warning';
                $message = 'Queued 2 Failing ERP jobs with Idempotency Keys (check /horizon/failed)';
                break;

            case 'spike':
                for ($i = 1; $i <= 50; $i++) {
                    $rand = rand(1, 10);
                    if ($rand <= 5) {
                        ProcessVipPaymentJob::dispatch('Client #' . $i, 'SPK-TX-' . $i, rand(100, 1500));
                    } elseif ($rand <= 8) {
                        DispatchCustomerNotificationJob::dispatch('user' . $i . '@enterprise.org', 'Receipt', 'INV-' . $i);
                    } else {
                        GenerateComplianceAuditPdfJob::dispatch('Audit #' . $i, 'Q1-2026', 150);
                    }
                }
                $message = 'Fired 50-Job Traffic Surge across all queues';
                break;

            case 'batch':
                $batchJobs = [];
                $tenant = 'Enterprise_Global_Holdings';
                for ($c = 1; $c <= 12; $c++) {
                    $batchJobs[] = new ProcessLedgerChunkJob($tenant, $c, 250);
                }

                $batch = Bus::batch($batchJobs)
                    ->name('Ledger Consolidation: Q4-2026')
                    ->onQueue('default')
                    ->dispatch();

                $message = "Dispatched Batch [{$batch->name}] with 12 chunked jobs (RAM protection demo)";
                break;

            case 'silenced':
                for ($i = 1; $i <= 5; $i++) {
                    HeartbeatTelemetryPingJob::dispatch('sensor_node_' . $i);
                    DispatchCustomerNotificationJob::dispatch('customer' . $i . '@enterprise.org', 'Daily Telemetry Digest', 'REF-SIL-' . $i);
                }
                $message = 'Dispatched 10 Silenced Jobs (Filtered out of Recent Jobs -> Stored in Horizon > Silenced Jobs)';
                break;

            case 'mixed':
            default:
                for ($i = 1; $i <= 10; $i++) {
                    ProcessVipPaymentJob::dispatch('Client ' . chr(65 + ($i % 5)), 'TX-' . rand(10000, 99999), rand(1000, 50000));
                    DispatchCustomerNotificationJob::dispatch('user' . $i . '@company.com', 'Confirmation', 'REF-' . rand(100, 999));
                    if ($i % 2 === 0) {
                        GenerateComplianceAuditPdfJob::dispatch('Client #' . $i, 'Annual-2026', 200);
                    }
                }
                $message = 'Queued 15 mixed enterprise jobs';
                break;
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'type' => $type,
                'message' => $message,
                'counts' => $this->getQueueCounts(),
            ]);
        }

        return back()->with($type, $message);
    }

    /**
     * Seed 24 hours of realistic past metrics for Horizon charts.
     */
    public function seedMetrics(Request $request): JsonResponse|RedirectResponse
    {
        \Illuminate\Support\Facades\Artisan::call('horizon:seed-metrics');
        $message = '24-hour historical metrics seeded successfully!';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'counts' => $this->getQueueCounts(),
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Clear / flush the demo queues.
     */
    public function clearQueues(Request $request): JsonResponse|RedirectResponse
    {
        try {
            Redis::connection()->del('queues:high');
            Redis::connection()->del('queues:default');
            Redis::connection()->del('queues:low');
            $message = 'Queues flushed';
        } catch (\Throwable $e) {
            $message = 'Error clearing queues';
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'counts' => $this->getQueueCounts(),
            ]);
        }

        return back()->with('info', $message);
    }

    /**
     * Get queue backlog counts.
     *
     * @return array<string, int>
     */
    protected function getQueueCounts(): array
    {
        try {
            return [
                'high' => (int) Redis::connection()->llen('queues:high'),
                'default' => (int) Redis::connection()->llen('queues:default'),
                'low' => (int) Redis::connection()->llen('queues:low'),
            ];
        } catch (\Throwable) {
            return ['high' => 0, 'default' => 0, 'low' => 0];
        }
    }
}
