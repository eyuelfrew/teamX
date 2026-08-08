# ProjectTracker — Launch Checklist

Company: **virallink digital**
Version: 1.0.0
Date: 2026-08-04

## 1. Server prerequisites

| Requirement | Minimum | Check |
|---|---|---|
| PHP | 8.0+ (PHP 8.3 recommended) | `php -v` |
| Extensions | pdo_mysql, sockets, mbstring, fileinfo | `php -m` |
| MySQL / MariaDB | 5.7+ / 10.4+ | `mysql --version` |
| Web server | Apache 2.4 with mod_rewrite, or Nginx | — |

Install on Ubuntu/Debian:
```bash
sudo apt install php php-mysql php-sockets php-mbstring php-fpm mysql-server
```

## 2. File deployment

```bash
# Copy the app to its final location (e.g. /var/www/virallink)
sudo cp -r /path/to/teamX /var/www/virallink
sudo chown -R www-data:www-data /var/www/virallink
```

Writable directories (created by `deploy/install_production.sh`):
- `uploads/` — file attachments
- `uploads/backups/` — database backups (blocked from web access by `.htaccess`)
- `config/` — written during install only

## 3. Install the application

1. Open `https://yourserver/setup.php` in a browser.
2. Step 1 — accept the license.
3. Step 2 — enter admin account + company name (**virallink digital**).
4. Step 3 — the base schema is installed automatically and you can log in.

> If `config/installed.php` already exists from testing, delete it first to re-run setup:
> `sudo rm /var/www/virallink/config/installed.php`

## 4. Environment & security

- `config/database.php` defaults to **production** (`APP_ENV=production`, errors hidden).
  Override only for troubleshooting: `APP_ENV=development APP_DEBUG=1 php ...`
- `.htaccess` blocks `config/`, `install/`, `docs/`, `uploads/backups/`, `.sql`, and log files.
  - **Apache:** `.htaccess` is active out of the box.
  - **Nginx:** the equivalent location blocks must be added — see §7.
- `phpinfo.php` now requires an admin login.
- Credentials live in `config/installed.php` / env vars — never commit real secrets.

Recommended: create a dedicated MySQL user instead of root:
```sql
CREATE USER 'tracker'@'localhost' IDENTIFIED BY 'STRONG_PASSWORD';
GRANT ALL PRIVILEGES ON project_tracker.* TO 'tracker'@'localhost';
FLUSH PRIVILEGES;
```

## 5. Scheduled tasks (cron)

Run `bash deploy/install_production.sh /var/www/virallink` to install, or manually:

```bash
crontab -e
# Daily cleanup of old notifications/chat/presence/activity logs at 2:00 AM
0 2 * * * php /var/www/virallink/cron_cleanup.php >> /var/www/virallink/uploads/cron.log 2>&1
```

Test once: `php /var/www/virallink/cron_cleanup.php`

## 6. WebSocket server (realtime notifications + presence)

- Requires PHP `sockets` extension.
- Listen address is `ws_host`/`ws_port` from `config/installed.php` (default `localhost:8080`).
- For LAN/WAN clients behind a reverse proxy, proxy ws/wss to `localhost:8080` and keep `ws_host` on localhost.

Install as a service:
```bash
sudo sed -e 's|/path/to/projecttracker|/var/www/virallink|g' \
    deploy/projecttracker-ws.service | sudo tee /etc/systemd/system/projecttracker-ws.service
sudo systemctl daemon-reload
sudo systemctl enable --now projecttracker-ws
journalctl -u projecttracker-ws -f   # watch logs
```

## 7. Nginx notes (if not using Apache)

```nginx
# Deny sensitive paths
location ~ ^/(config|install|deploy|docs)/ { deny all; }
location ~ \.(sql|log|bak)$ { deny all; }
location /uploads/backups/ { deny all; }

# WebSocket proxy
location /ws/ {
    proxy_pass http://127.0.0.1:8080;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "upgrade";
}

# App root: document root should be the project root (PHP files are at root level)
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

## 8. Backups

- In-app: **Settings → Backup** (admin) creates a full `.sql` dump in `uploads/backups/` and lets you download it. Backups are never web-accessible.
- Recommended external routine — nightly dump off-server:
  ```bash
  0 3 * * * mysqldump -u tracker -p'SECRET' project_tracker | gzip > /var/backups/virallink-$(date +\%Y\%m\%d).sql.gz
  ```
- Store at least one backup off-site (object storage / another server).

## 9. Post-launch verification

- [ ] `php -l` clean across the app (`find . -name '*.php' -exec php -l {} \; | grep -v "No syntax"`)
- [ ] Setup wizard runs clean on the live URL
- [ ] Login, register, password reset render correctly
- [ ] Dashboard loads; charts render; stat counters animate
- [ ] Real-time notifications: open two tabs, create a task, badge appears in the other tab
- [ ] Backup works (Settings → Backup → Download → restore test on a scratch DB)
- [ ] Cron runs without errors (`tail uploads/cron.log`)
- [ ] WebSocket service active (`systemctl status projecttracker-ws`)
- [ ] HTTPS enabled (free: Let's Encrypt / `certbot`)
- [ ] Admin password changed from any default
- [ ] Company name shows as **virallink digital** in the UI

## 10. Branding (virallink digital)

- `config/installed.php` → `COMPANY_NAME = 'virallink digital'` ✓
- `app_settings` table → `company_name = virallink digital`, `company_email = info@virallinkdigital.com`, `timezone = Africa/Addis_Ababa` ✓
- Logo/wordmark colors: `--accent #6c5ce7` (see `assets/css/style.css`).
