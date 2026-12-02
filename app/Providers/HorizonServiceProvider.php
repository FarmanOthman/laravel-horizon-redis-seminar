<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        parent::boot();

        // ----------------------------------------------------------------------
        // Enterprise Alerting Channels:
        // Horizon calculates wait times and fires notifications when thresholds
        // defined in config/horizon.php ('waits') are breached.
        // ----------------------------------------------------------------------
        // Horizon::routeSlackNotificationsTo(env('HORIZON_SLACK_WEBHOOK_URL', 'https://hooks.slack.com/...'), '#ops-alerts');
        // Horizon::routeMailNotificationsTo(env('HORIZON_ALERT_EMAIL', 'ops-oncall@enterprise.org'));
        // Horizon::routeSmsNotificationsTo(env('HORIZON_ALERT_PHONE', '+15551234567'));

        // Listen for SLA breach events to route to enterprise observability (PagerDuty, Datadog)
        \Illuminate\Support\Facades\Event::listen(
            \Laravel\Horizon\Events\LongWaitDetected::class,
            function (\Laravel\Horizon\Events\LongWaitDetected $event) {
                \Illuminate\Support\Facades\Log::warning(
                    "SLA Alert: High queue wait time detected on [{$event->connection}:{$event->queue}] " .
                    "({$event->seconds}s wait time exceeded threshold)."
                );
            }
        );
    }

    /**
     * Register the Horizon gate.
     *
     * This gate determines who can access Horizon in non-local environments.
     */
    protected function gate(): void
    {
        Gate::define('viewHorizon', function ($user = null) {
            // Accessible for enterprise seminar demo
            return true;
        });
    }
}
