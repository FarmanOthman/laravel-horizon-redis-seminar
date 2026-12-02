<!DOCTYPE html>
<html lang="en" class="h-full bg-[#0a0a0c] text-zinc-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Horizon Queue Simulator</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
    </style>
</head>
<body class="min-h-full flex flex-col justify-between p-6 sm:p-10 selection:bg-indigo-600 selection:text-white">
    
    <div class="max-w-3xl mx-auto w-full my-auto space-y-6">
        
        <!-- Header -->
        <header class="flex items-center justify-between pb-6 border-b border-zinc-800/80">
            <div class="flex items-center gap-3">
                <div class="h-9 w-9 rounded-xl bg-gradient-to-tr from-indigo-600 to-violet-500 flex items-center justify-center font-bold text-white shadow-md shadow-indigo-500/20">
                    LH
                </div>
                <div>
                    <h1 class="text-base font-semibold text-white tracking-tight">Horizon Simulator</h1>
                    <div class="flex items-center gap-2 mt-0.5">
                        <span class="inline-flex items-center gap-1.5 text-xs text-zinc-400">
                            <span class="w-2 h-2 rounded-full {{ $horizonMasterCount > 0 ? 'bg-emerald-500 animate-pulse' : 'bg-amber-500' }}"></span>
                            Horizon {{ $horizonMasterCount > 0 ? 'Active' : 'Standby' }}
                        </span>
                        <span class="text-zinc-700">&bull;</span>
                        <span class="text-xs text-zinc-500 font-mono">Redis 127.0.0.1:6379</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ url('/presentation.html') }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-zinc-300 hover:text-white bg-zinc-900 hover:bg-zinc-800 border border-zinc-700/80 rounded-lg transition">
                    <span>Slides</span>
                    <span class="text-indigo-400 font-mono text-[10px]">&rarr;</span>
                </a>
                <a href="{{ url('/horizon-presentation.pdf') }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-indigo-300 hover:text-white bg-indigo-950/40 hover:bg-indigo-900/60 border border-indigo-800/60 rounded-lg transition">
                    <span>PDF Slides</span>
                    <svg class="w-3.5 h-3.5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </a>
                <a href="{{ url('/enterprise-horizon-report.pdf') }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-rose-300 hover:text-white bg-rose-950/40 hover:bg-rose-900/60 border border-rose-800/60 rounded-lg transition">
                    <span>PDF Report</span>
                    <svg class="w-3.5 h-3.5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </a>
                <a href="{{ url('/horizon') }}" target="_blank" class="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-500 rounded-lg transition shadow-sm">
                    <span>Open Dashboard</span>
                    <svg class="w-3.5 h-3.5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                </a>
            </div>
        </header>

        <!-- Queue Status Counters -->
        <div class="grid grid-cols-3 gap-3">
            <div class="bg-zinc-900/40 border border-zinc-800/70 rounded-xl p-4">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-medium text-rose-400 tracking-wide uppercase">High</span>
                    <span class="text-[11px] text-zinc-500">VIP</span>
                </div>
                <div class="text-2xl font-semibold text-white mt-1 font-mono" id="count-high">{{ $highCount }}</div>
            </div>

            <div class="bg-zinc-900/40 border border-zinc-800/70 rounded-xl p-4">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-medium text-indigo-400 tracking-wide uppercase">Default</span>
                    <span class="text-[11px] text-zinc-500">Standard</span>
                </div>
                <div class="text-2xl font-semibold text-white mt-1 font-mono" id="count-default">{{ $defaultCount }}</div>
            </div>

            <div class="bg-zinc-900/40 border border-zinc-800/70 rounded-xl p-4">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-medium text-amber-400 tracking-wide uppercase">Low</span>
                    <span class="text-[11px] text-zinc-500">Batch / Audit</span>
                </div>
                <div class="text-2xl font-semibold text-white mt-1 font-mono" id="count-low">{{ $lowCount }}</div>
            </div>
        </div>

        <!-- Notification Toast (dynamically updated) -->
        <div id="toast" class="hidden p-3.5 rounded-xl border text-xs font-medium flex items-center justify-between transition-all">
            <span id="toast-text"></span>
            <a href="{{ url('/horizon') }}" target="_blank" class="underline text-xs ml-3 whitespace-nowrap">View in Horizon &rarr;</a>
        </div>

        <!-- 4 Primary Action Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            
            <!-- 1. VIP Settlement -->
            <button onclick="dispatch('vip')" class="group text-left p-4 rounded-xl bg-zinc-900/50 border border-zinc-800/80 hover:border-rose-500/40 hover:bg-zinc-900 transition flex flex-col justify-between min-h-[105px]">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-white group-hover:text-rose-300 transition">VIP Settlement</span>
                        <span class="text-[11px] font-mono text-rose-400 bg-rose-950/60 border border-rose-900/50 px-2 py-0.5 rounded">queue:high</span>
                    </div>
                    <p class="text-xs text-zinc-400 mt-1.5 leading-snug">Instant post-auth ledger entry &amp; receipt.</p>
                </div>
                <div class="text-[11px] font-medium text-zinc-500 group-hover:text-rose-400 transition mt-3 flex items-center gap-1">
                    <span>+5 Jobs</span>
                    <span>&rarr;</span>
                </div>
            </button>

            <!-- 2. Compliance PDFs -->
            <button onclick="dispatch('heavy')" class="group text-left p-4 rounded-xl bg-zinc-900/50 border border-zinc-800/80 hover:border-amber-500/40 hover:bg-zinc-900 transition flex flex-col justify-between min-h-[105px]">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-white group-hover:text-amber-300 transition">Compliance PDFs</span>
                        <span class="text-[11px] font-mono text-amber-400 bg-amber-950/60 border border-amber-900/50 px-2 py-0.5 rounded">queue:low</span>
                    </div>
                    <p class="text-xs text-zinc-400 mt-1.5 leading-snug">Heavy batch audits (prevents HoL blocking).</p>
                </div>
                <div class="text-[11px] font-medium text-zinc-500 group-hover:text-amber-400 transition mt-3 flex items-center gap-1">
                    <span>+3 Jobs</span>
                    <span>&rarr;</span>
                </div>
            </button>

            <!-- 3. Traffic Surge -->
            <button onclick="dispatch('spike')" class="group text-left p-4 rounded-xl bg-zinc-900/50 border border-zinc-800/80 hover:border-indigo-500/40 hover:bg-zinc-900 transition flex flex-col justify-between min-h-[105px]">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-white group-hover:text-indigo-300 transition">Traffic Surge</span>
                        <span class="text-[11px] font-mono text-indigo-400 bg-indigo-950/60 border border-indigo-900/50 px-2 py-0.5 rounded">auto-balancing</span>
                    </div>
                    <p class="text-xs text-zinc-400 mt-1.5 leading-snug">Rapid load to trigger dynamic worker balancing.</p>
                </div>
                <div class="text-[11px] font-medium text-zinc-500 group-hover:text-indigo-400 transition mt-3 flex items-center gap-1">
                    <span>+50 Mixed Jobs</span>
                    <span>&rarr;</span>
                </div>
            </button>

            <!-- 4. ERP Timeout -->
            <button onclick="dispatch('fail')" class="group text-left p-4 rounded-xl bg-zinc-900/50 border border-zinc-800/80 hover:border-purple-500/40 hover:bg-zinc-900 transition flex flex-col justify-between min-h-[105px]">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-white group-hover:text-purple-300 transition">ERP Gateway Failure</span>
                        <span class="text-[11px] font-mono text-purple-400 bg-purple-950/60 border border-purple-900/50 px-2 py-0.5 rounded">fails &bull; idemp</span>
                    </div>
                    <p class="text-xs text-zinc-400 mt-1.5 leading-snug">Simulates HTTP 503 for 1-click retry demo.</p>
                </div>
                <div class="text-[11px] font-medium text-zinc-500 group-hover:text-purple-400 transition mt-3 flex items-center gap-1">
                    <span>Inspect Failed Job</span>
                    <span>&rarr;</span>
                </div>
            </button>

            <!-- 5. Memory-Safe Chunked Batch -->
            <button onclick="dispatch('batch')" class="sm:col-span-2 group text-left p-4 rounded-xl bg-gradient-to-r from-zinc-900/60 to-indigo-950/30 border border-zinc-800/80 hover:border-emerald-500/40 hover:bg-zinc-900 transition flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold text-white group-hover:text-emerald-300 transition">📦 Chunked Job Batch</span>
                        <span class="text-[11px] font-mono text-emerald-400 bg-emerald-950/60 border border-emerald-900/50 px-2 py-0.5 rounded">Bus::batch &bull; RAM Safe</span>
                    </div>
                    <p class="text-xs text-zinc-400 mt-1">Chunks large dataset into 12 discrete jobs with live progress tracking in Horizon.</p>
                </div>
                <div class="text-[11px] font-medium text-zinc-500 group-hover:text-emerald-400 transition flex items-center gap-1 whitespace-nowrap ml-4">
                    <span>Dispatch Batch</span>
                    <span>&rarr;</span>
                </div>
            </button>

        </div>

        <!-- Footer Utilities -->
        <div class="pt-3 flex flex-wrap items-center justify-between gap-2.5 text-xs text-zinc-500">
            <div class="flex items-center gap-2.5">
                <button onclick="dispatch('mixed')" class="hover:text-zinc-300 transition">+15 Mixed</button>
                <span>&bull;</span>
                <button onclick="dispatch('silenced')" class="hover:text-amber-400 text-amber-400/90 font-medium transition">🔇 Test Silenced Jobs (+10)</button>
                <span>&bull;</span>
                <button onclick="seedMetrics()" class="hover:text-indigo-400 text-indigo-400/80 transition">Seed 24h Metrics</button>
            </div>
            <div class="flex items-center gap-2.5">
                <a href="{{ url('/horizon/silenced-jobs') }}" target="_blank" class="hover:text-amber-300 text-zinc-400 transition">Silenced Tab &rarr;</a>
                <span>&bull;</span>
                <button onclick="clearQueues()" class="hover:text-rose-400 transition">Flush Queues</button>
            </div>
        </div>

    </div>

    <!-- Script for instant, zero-reload dispatching -->
    <script>
        async function dispatch(action) {
            try {
                const res = await fetch("{{ route('demo.dispatch') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ action })
                });
                const data = await res.json();
                showToast(data.message, data.type);
                updateCounts(data.counts);
            } catch (err) {
                console.error(err);
            }
        }

        async function seedMetrics() {
            try {
                const res = await fetch("{{ route('demo.seed') }}", {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                const data = await res.json();
                showToast(data.message, 'success');
            } catch (err) {
                console.error(err);
            }
        }

        async function clearQueues() {
            try {
                const res = await fetch("{{ route('demo.clear') }}", {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                const data = await res.json();
                showToast('Queues flushed successfully', 'info');
                updateCounts(data.counts);
            } catch (err) {
                console.error(err);
            }
        }

        function updateCounts(counts) {
            if (!counts) return;
            document.getElementById('count-high').textContent = counts.high ?? 0;
            document.getElementById('count-default').textContent = counts.default ?? 0;
            document.getElementById('count-low').textContent = counts.low ?? 0;
        }

        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            const text = document.getElementById('toast-text');
            text.textContent = message;

            toast.className = 'p-3 rounded-xl border text-xs font-medium flex items-center justify-between transition-all ';
            if (type === 'warning') {
                toast.className += 'bg-amber-950/70 border-amber-800 text-amber-200';
            } else if (type === 'info') {
                toast.className += 'bg-zinc-900 border-zinc-700 text-zinc-300';
            } else {
                toast.className += 'bg-emerald-950/70 border-emerald-800 text-emerald-200';
            }

            toast.classList.remove('hidden');
        }
    </script>
</body>
</html>
