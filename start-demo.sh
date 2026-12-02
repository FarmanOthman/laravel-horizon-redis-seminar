#!/usr/bin/env bash
# ==============================================================================
# ISA Seminar: Laravel Horizon & Redis Enterprise Demo Launcher
# ==============================================================================

set -e

echo ""
echo "🚀 =================================================================="
echo "   ISA Seminar: Laravel Horizon & Redis Enterprise Demo"
echo "=================================================================="
echo ""

# 1. Check Redis Container
echo "📦 [1/3] Ensuring Redis is running in the background..."
docker compose up -d redis > /dev/null 2>&1
echo "   ✓ Redis is ready on 127.0.0.1:6379"

# 2. Test Connection
echo "🔌 [2/3] Verifying Laravel -> Redis connection..."
php artisan tinker --execute="Illuminate\Support\Facades\Redis::ping();" > /dev/null 2>&1
echo "   ✓ Redis Ping successful (PONG)"

# 3. Instructions
echo "✨ [3/3] Ready for your presentation!"
echo ""
echo "------------------------------------------------------------------"
echo "📋 HOW TO RUN DURING THE SEMINAR:"
echo "------------------------------------------------------------------"
echo "Open TWO terminal tabs:"
echo ""
echo "  [Tab 1 - Web Server]:"
echo "    php artisan serve"
echo ""
echo "  [Tab 2 - Horizon Supervisor Daemon]:"
echo "    php artisan horizon"
echo ""
echo "------------------------------------------------------------------"
echo "🌐 BROWSER URLS TO OPEN:"
echo "------------------------------------------------------------------"
echo "  1. Demo Control Panel : http://127.0.0.1:8000"
echo "  2. Horizon Dashboard  : http://127.0.0.1:8000/horizon"
echo ""
echo "------------------------------------------------------------------"
echo "💡 SIMULATION SHORTCUT (Optional CLI):"
echo "------------------------------------------------------------------"
echo "  php artisan enterprise:simulate --type=spike --count=50"
echo "  php artisan enterprise:simulate --type=fail --count=3"
echo "------------------------------------------------------------------"
echo ""
