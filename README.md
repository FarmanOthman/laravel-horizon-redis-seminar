# Enterprise Asynchronous Workloads with Laravel Horizon & Redis

> **ISA Seminar Project**  
> A dedicated Laravel application demonstrating how **Laravel Horizon** and **Redis** solve mission-critical asynchronous workload challenges in enterprise environments.

---

## 🎯 Seminar Focus & Concept

In an enterprise environment, background job processing is not just about sending occasional emails. Enterprises handle:
- **Mission-critical financial transactions** (instant VIP payments, wire settlements) with sub-second SLA requirements.
- **Resource-heavy batch operations** (500-page monthly compliance audits, regulatory PDF generation).
- **Intermittent third-party integrations** (SAP, Oracle NetSuite, Stripe, Salesforce) that experience API rate limits or transient outages.

### The Enterprise Problems: Head-of-Line Blocking vs. Queue Starvation
1. **Head-of-Line Blocking**: When fast tasks and long-running batch jobs share a single FIFO queue, a sudden burst of 2,000 PDF invoices delays the fast tasks queued behind them.
2. **Queue Starvation**: In naive multi-queue priority systems, lower-priority queues may never receive worker cycles if high-priority queues receive continuous traffic.
3. **Synchronous vs. Asynchronous Demarcation**: Payment authorization must be executed **synchronously** at checkout for immediate confirmation; only subsequent ledger reconciliation, receipts, and audits should be dispatched to background queues.
4. **Static Worker Inefficiency**: Traditional `queue:work` daemons run fixed allocations. If queue `high` has 10,000 pending jobs while `low` has 0, workers assigned to `low` sit idle while transactions stall.
5. **The Retry Trap (Idempotency Required)**: 1-click retrying a failed third-party integration job (e.g., Stripe, SAP) without an **Idempotency Key** risks charging a customer twice or creating duplicate accounting records.

### Choosing the Right Queue Driver

| Queue Driver | Best Suited For | Operational Trade-offs |
| :--- | :--- | :--- |
| **Sync** | Simple, local scripts or tasks that must execute immediately within the HTTP cycle. | Blocks the HTTP response; unacceptable for web UX under load. |
| **Database** | Low-to-moderate workloads; simple infrastructure; requires ACID transaction rollbacks. | Adds table I/O to primary database; lower throughput at extreme scale. |
| **Redis** | High-throughput, sub-millisecond in-memory operations; required by **Laravel Horizon**. | Requires Redis memory monitoring, persistence planning (AOF/RDB), and infrastructure management. |

### The Solution: Laravel Horizon + Redis
- **Redis as the In-Memory Broker**: Delivers atomic queue push/pop operations with sub-millisecond latency.
- **Laravel Horizon as the Command Center**:
  - **Dynamic Worker Balancing**: Balances worker processes across queues within configured supervisor limits (`minProcesses` to `maxProcesses`) based on real-time wait times.
  - **Multi-Queue Priority & Isolation**: Eliminates Head-of-Line blocking by segregating `high`, `default`, and `low` tiers.
  - **Tagged Multi-Tenant Observability**: Real-time indexing of custom tags (`tenant:JPMorgan`, `tx:TX-84920`, `idemp:...`) for instant job tracking.
  - **SLA Telemetry & Event Hooks**: Computes queue wait times and fires `LongWaitDetected` events that applications route to Slack or PagerDuty.
  - **Remediation with Idempotency**: Inspects stack traces and serialized payload, allowing safe 1-click retries when jobs implement idempotency keys.

---

## 🏗 Architecture Overview

```mermaid
flowchart LR
    subgraph ClientLayer ["1. Ingestion Layer"]
        User["Enterprise User / API"] --> App["Laravel App (HTTP)"]
    end

    subgraph BrokerLayer ["2. In-Memory Broker"]
        App -- "Push High Priority" --> QHigh[("Redis: queues:high\n(VIP Payments)")]
        App -- "Push Normal" --> QDef[("Redis: queues:default\n(Notifications/ERP)")]
        App -- "Push Low Priority" --> QLow[("Redis: queues:low\n(Compliance PDFs)")]
    end

    subgraph HorizonLayer ["3. Horizon Orchestrator"]
        Horizon["Laravel Horizon Master\n(Auto-Balancing Supervisor)"]
        Horizon -. "Monitors Wait Times\n& Shifts Workers" .-> W1["Worker 1 (high)"]
        Horizon -.-> W2["Worker 2 (high)"]
        Horizon -.-> W3["Worker 3 (default)"]
        Horizon -.-> W4["Worker 4 (low)"]
    end

    subgraph TelemetryLayer ["4. Observability & Remediation"]
        Dashboard["Horizon Real-Time Dashboard\n(Throughput, Wait Times, Retries)"]
        Horizon --> Dashboard
    end

    QHigh --> W1
    QHigh --> W2
    QDef --> W3
    QLow --> W4
```

---

## ⚡ Quick Start for the Presentation

### 1. Ensure Redis is Running
Redis runs seamlessly in the background:
```bash
docker compose up -d redis
```

### 2. Launch the Application
Open two terminal windows:

**Terminal 1 (Web Server):**
```bash
php artisan serve
```

**Terminal 2 (Horizon Supervisor):**
```bash
php artisan horizon
```

### 3. Open in Browser
- **Demo Interactive Hub**: [http://127.0.0.1:8000](http://127.0.0.1:8000)
- **Laravel Horizon Dashboard**: [http://127.0.0.1:8000/horizon](http://127.0.0.1:8000/horizon)

---

## 🎬 Seminar Demo Walkthrough (Step-by-Step)

| Step | Action on Demo Hub (`/`) | What Happens in Background | What to Show on Horizon (`/horizon`) |
| :--- | :--- | :--- | :--- |
| **1. Baseline Status** | Open `/` and `/horizon` side-by-side | Horizon master supervisor is active with 3 queue tiers (`high`, `default`, `low`). | Show the **Dashboard** overview: Current Workload, Wait Times (0s), Active Supervisors. |
| **2. Priority Isolation** | Click **"💳 VIP Payment Authorizations"** | Dispatches 5 high-priority payments to `queues:high`. | Show **Recent Jobs**: Sub-second execution, custom tags (`payment`, `vip`, `tenant:JP_Morgan`). |
| **3. Heavy Workload Separation** | Click **"📄 Heavy Compliance Audit PDFs"** | Dispatches 3 heavy jobs (1.5s - 3s) to `queues:low`. | Notice how low-priority jobs process steadily without blocking high-priority payments. |
| **4. Traffic Surge & Auto-Balancing** | Click **"⚡ Rapid Traffic Spike (+50 Jobs)"** | Pushes 50 jobs across queues simultaneously. | Go to **Workload** and **Dashboard**: Watch Horizon dynamically scale workers, throughput graph spiking to 100+ jobs/min, and wait times balancing out! |
| **5. Third-Party Failure & 1-Click Retry** | Click **"⚠️ Third-Party ERP Timeout"** | Dispatches ERP sync job that throws simulated `HTTP 503` error. | Go to **Failed Jobs** (`/horizon/failed`): Point out the formatted exception, stack trace, and serialized payload. Click **"Retry"** live! |

---

## 💻 Optional Terminal Simulation Command

You can also trigger simulated traffic directly from the terminal during your talk:

```bash
# Mixed enterprise workload
php artisan enterprise:simulate --type=mixed --count=20

# Simulate a heavy flash-sale spike
php artisan enterprise:simulate --type=spike --count=60

# Simulate failed third-party integrations
php artisan enterprise:simulate --type=fail --count=3

# Simulate VIP high-priority payments only
php artisan enterprise:simulate --type=vip --count=10
```

---

## 🛠 Project Structure & Key Files

- [`config/horizon.php`](config/horizon.php): Configured with enterprise SLA wait thresholds (`waits`), supervisor definitions, and dynamic `auto` balancing.
- [`app/Jobs/ProcessVipPaymentJob.php`](app/Jobs/ProcessVipPaymentJob.php): High-priority payment authorization job (`high` queue) with custom Horizon tags.
- [`app/Jobs/GenerateComplianceAuditPdfJob.php`](app/Jobs/GenerateComplianceAuditPdfJob.php): Long-running batch compliance PDF generation (`low` queue).
- [`app/Jobs/SyncThirdPartyErpGatewayJob.php`](app/Jobs/SyncThirdPartyErpGatewayJob.php): Intermittent failing job to showcase failed job inspection & retry.
- [`app/Http/Controllers/HorizonDemoController.php`](app/Http/Controllers/HorizonDemoController.php): Interactive web controller for the demo hub.
- [`resources/views/demo.blade.php`](resources/views/demo.blade.php): Modern, executive-ready presentation UI.
- [`app/Console/Commands/SimulateEnterpriseTrafficCommand.php`](app/Console/Commands/SimulateEnterpriseTrafficCommand.php): CLI traffic generator.
