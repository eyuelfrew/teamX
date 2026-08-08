#!/usr/bin/env bash
# ProjectTracker production setup helper
#
# Usage:
#   bash deploy/install_production.sh /path/to/projecttracker
#
# This script:
#   1. Verifies required PHP extensions
#   2. Ensures writable directories (uploads, uploads/backups, config)
#   3. Installs the daily cleanup cron job
#   4. (Optional) Installs the WebSocket server as a systemd service
#
# Run as the user who owns the app (NOT with sudo for the file permission steps).

set -euo pipefail

APP_DIR="${1:?Usage: $0 /path/to/projecttracker}"
APP_DIR="$(cd "$APP_DIR" && pwd)"
WS_SERVICE=0

echo "== ProjectTracker production setup =="
echo "App directory: $APP_DIR"
echo

# 1. PHP extension check
echo "== Checking PHP extensions =="
MISSING=0
for ext in pdo_mysql sockets mbstring; do
    if php -m | grep -qi "$ext"; then
        echo "  [OK] $ext"
    else
        echo "  [MISSING] $ext"
        MISSING=1
    fi
done
if [ "$MISSING" = "1" ]; then
    echo "ERROR: Install the missing PHP extensions before launching."
    echo "  Ubuntu/Debian: sudo apt install php-mysql php-sockets php-mbstring"
    exit 1
fi
echo

# 2. Writable directories
echo "== Setting directory permissions =="
for dir in uploads uploads/backups config; do
    if [ ! -d "$APP_DIR/$dir" ]; then
        mkdir -p "$APP_DIR/$dir"
    fi
    chmod 775 "$APP_DIR/$dir"
    echo "  [OK] $APP_DIR/$dir (writable)"
done
echo

# 3. Cron job for daily cleanup (2:00 AM)
echo "== Installing cleanup cron job =="
CRON_LINE="0 2 * * * php $APP_DIR/cron_cleanup.php >> $APP_DIR/uploads/cron.log 2>&1"
( crontab -l 2>/dev/null | grep -v "cron_cleanup.php" ; echo "$CRON_LINE" ) | crontab -
echo "  [OK] Installed: $CRON_LINE"
echo

# 4. WebSocket systemd service (optional)
echo "== WebSocket service =="
echo "To run realtime notifications/presence, install the systemd unit:"
echo "  sudo sed -e 's|/path/to/projecttracker|$APP_DIR|g' \\"
echo "      deploy/projecttracker-ws.service | sudo tee /etc/systemd/system/projecttracker-ws.service"
echo "  sudo systemctl daemon-reload"
echo "  sudo systemctl enable --now projecttracker-ws"
echo
echo "Verification:"
echo "  php $APP_DIR/cron_cleanup.php"
echo
echo "== Done. See docs/LAUNCH_CHECKLIST.md for the full launch checklist. =="
