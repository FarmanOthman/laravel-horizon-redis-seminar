<?php

namespace Tests\Feature;

use App\Jobs\DispatchCustomerNotificationJob;
use App\Jobs\GenerateComplianceAuditPdfJob;
use App\Jobs\ProcessVipPaymentJob;
use App\Jobs\SyncThirdPartyErpGatewayJob;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class HorizonEnterpriseDemoTest extends TestCase
{
    public function test_demo_control_panel_is_accessible(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Horizon Simulator');
    }

    public function test_horizon_dashboard_is_accessible(): void
    {
        $response = $this->get('/horizon');
        $response->assertStatus(200);
    }

    public function test_dispatch_vip_jobs(): void
    {
        Queue::fake();

        $response = $this->post('/demo/dispatch', ['action' => 'vip']);
        $response->assertRedirect();

        Queue::assertPushed(ProcessVipPaymentJob::class, 5);
    }

    public function test_dispatch_heavy_report_jobs(): void
    {
        Queue::fake();

        $response = $this->post('/demo/dispatch', ['action' => 'heavy']);
        $response->assertRedirect();

        Queue::assertPushed(GenerateComplianceAuditPdfJob::class, 3);
    }

    public function test_dispatch_failing_erp_jobs(): void
    {
        Queue::fake();

        $response = $this->post('/demo/dispatch', ['action' => 'fail']);
        $response->assertRedirect();

        Queue::assertPushed(SyncThirdPartyErpGatewayJob::class, 2);
    }

    public function test_dispatch_batch_jobs(): void
    {
        \Illuminate\Support\Facades\Bus::fake();

        $response = $this->post('/demo/dispatch', ['action' => 'batch']);
        $response->assertRedirect();

        \Illuminate\Support\Facades\Bus::assertBatched(function (\Illuminate\Bus\PendingBatch $batch) {
            return count($batch->jobs) === 12;
        });
    }

    public function test_dispatch_silenced_jobs(): void
    {
        Queue::fake();

        $response = $this->post('/demo/dispatch', ['action' => 'silenced']);
        $response->assertRedirect();

        Queue::assertPushed(\App\Jobs\HeartbeatTelemetryPingJob::class, 5);
        Queue::assertPushed(DispatchCustomerNotificationJob::class, 5);
    }

    public function test_artisan_simulation_command(): void
    {
        Queue::fake();

        $this->artisan('enterprise:simulate', ['--type' => 'vip', '--count' => 4])
            ->assertSuccessful();

        Queue::assertPushed(ProcessVipPaymentJob::class, 4);
    }
}
