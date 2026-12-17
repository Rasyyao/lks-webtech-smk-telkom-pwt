# Production Server Setup Guide (Ubuntu 24.04 LTS)

This guide sets up the **LKS Web Technology Training Platform** (Laravel website + isolated Node.js grader) on a single dedicated Ubuntu 24.04 LTS server.

> **Important:** Use a dedicated VPS that does not host unrelated production websites. Student code executes on this server (isolated under the `grader` Linux user and isolated MySQL databases), and builds can briefly use most of the CPU.

---

## Server Requirements

| Resource | Minimum | Recommended |
|---|---|---|
| OS | Ubuntu 24.04 LTS | Ubuntu 24.04 LTS |
| CPU | 2 vCPU | 4 vCPU |
| RAM | 4 GB (+ 2 GB swap) | 8 GB |
| Disk | 40 GB SSD | 60 GB SSD |
| Network | Public IPv4 (HTTP or HTTPS) | Domain + HTTPS (Let's Encrypt) |

---

## 1. Install Base Packages

SSH into the server as a sudo-enabled user and install Nginx, PHP 8.3/8.4, Composer, Node.js 22 LTS, MySQL 8, and `unzip`:

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y \
  nginx mysql-server git curl unzip zip ca-certificates gnupg \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-xml php8.3-mbstring \
  php8.3-curl php8.3-zip php8.3-bcmath php8.3-gd php8.3-intl
```

Install **Composer**:

```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
composer --version
```

Install **Node.js 22 LTS**:

```bash
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs
node -v && npm -v
```

*(Optional but recommended on 4 GB RAM VPS)* Add 2 GB swap so `npm run build` + Chromium never hit OOM:

```bash
sudo fallocate -l 2G /swapfile
sudo chmod 600 /swapfile
sudo mkswap /swapfile
sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
```

---

## 2. Create Users, Groups, and Folder Layout

The website runs as `www-data`. The grader runs as an unprivileged `grader` user that **cannot read** `/var/www/lks` or `.env`.

```bash
# Shared group for exchanging submission ZIPs and result.json in /srv/grader
sudo groupadd -f lks-grader

# Create dedicated unprivileged grader user (with home dir for Playwright cache)
sudo useradd -r -m -d /home/grader -s /bin/bash -g lks-grader grader

# Add www-data to the shared group
sudo usermod -aG lks-grader www-data

# Create server directories
sudo mkdir -p /var/www/lks
sudo mkdir -p /opt/grader
sudo mkdir -p /srv/grader/modules /srv/grader/inbox /srv/grader/runs /srv/grader/results

# Lock down /var/www/lks so grader cannot read website code or .env
sudo chown -R www-data:www-data /var/www/lks
sudo chmod 750 /var/www/lks

# Set shared permissions on /srv/grader
sudo chown root:lks-grader /srv/grader
sudo chmod 750 /srv/grader

sudo chown www-data:lks-grader /srv/grader/modules /srv/grader/inbox
sudo chmod 2770 /srv/grader/modules /srv/grader/inbox

sudo chown grader:lks-grader /srv/grader/runs /srv/grader/results
sudo chmod 2770 /srv/grader/runs /srv/grader/results
```

Verify the security boundary (`grader` must NOT be able to list `/var/www/lks`):

```bash
sudo -u grader ls /var/www/lks
# Expected: ls: cannot open directory '/var/www/lks': Permission denied
```

---

## 3. Configure MySQL Isolation

Create two strictly isolated MySQL accounts:
- `lks_web`: full access ONLY to `lks_app` (the website database).
- `grader`: access ONLY to `grading_db` and ephemeral `grading_run_*` databases (NEVER `lks_app`).

```bash
sudo mysql
```

Run the following SQL (replace both strong passwords):

```sql
-- 1. Website database and user
CREATE DATABASE IF NOT EXISTS lks_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'lks_web'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_STRONG_APP_PASSWORD';
GRANT ALL PRIVILEGES ON lks_app.* TO 'lks_web'@'127.0.0.1';

-- 2. Grader database and isolated wildcard grant for randomized per-run databases
CREATE DATABASE IF NOT EXISTS grading_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'grader'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_STRONG_GRADER_PASSWORD';
GRANT ALL PRIVILEGES ON `grading_db`.* TO 'grader'@'127.0.0.1';
GRANT ALL PRIVILEGES ON `grading_run\_%`.* TO 'grader'@'127.0.0.1';

FLUSH PRIVILEGES;
EXIT;
```

> **Note on `grading_run\_%`:** The escaped underscore (`\_`) restricts the `grader` MySQL user strictly to databases whose names start with `grading_run_`. Every grading run creates a fresh `grading_run_<submission_id>_<8hex>` database, imports `dump.sql`, runs all tests, and drops the database in `finally`. The `grader` user has zero access to `lks_app`.

Verify MySQL only listens on `127.0.0.1`:

```bash
grep -E '^bind-address' /etc/mysql/mysql.conf.d/mysqld.cnf
# Expected: bind-address = 127.0.0.1
```

---

## 4. Deploy the Laravel Website (`/var/www/lks`)

Clone the repository into `/var/www/lks` and install production dependencies:

```bash
sudo -u www-data git clone https://github.com/Rasyyao/lks-webtech-smk-telkom-pwt.git /var/www/lks
cd /var/www/lks

sudo -u www-data composer install --no-dev --optimize-autoloader
sudo -u www-data npm ci
sudo -u www-data npm run build
```

Ensure Laravel writable directories have proper permissions:

```bash
sudo chmod -R 775 /var/www/lks/storage /var/www/lks/bootstrap/cache
```

---

## 5. Configure Production `.env`

```bash
sudo -u www-data cp /var/www/lks/.env.example /var/www/lks/.env
sudo chmod 640 /var/www/lks/.env
sudo -u www-data php /var/www/lks/artisan key:generate
```

Edit `/var/www/lks/.env`:

```dotenv
APP_NAME="LKS Training Platform"
APP_ENV=production
APP_DEBUG=false
APP_URL=http://YOUR_SERVER_IP_OR_DOMAIN

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lks_app
DB_USERNAME=lks_web
DB_PASSWORD=REPLACE_WITH_STRONG_APP_PASSWORD

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=false
# Change SESSION_SECURE_COOKIE=true only after enabling HTTPS!

QUEUE_CONNECTION=database
CACHE_STORE=database
FILESYSTEM_DISK=local

# Production Grader Configuration
GRADER_BINARY=/opt/grader/bin/grade
GRADER_DATA_DIR=/srv/grader
GRADER_SUDO_USER=grader
GRADER_USE_SUDO=true
GRADER_DB_CONNECTION=mysql
GRADER_DB_HOST=127.0.0.1
GRADER_DB_PORT=3306
GRADER_DB_DATABASE=grading_db
GRADER_DB_PREFIX=grading_run
GRADER_DB_RANDOMIZE=true
GRADER_DB_USERNAME=grader
GRADER_DB_PASSWORD=REPLACE_WITH_STRONG_GRADER_PASSWORD
```

Run migrations and optimize caches:

```bash
cd /var/www/lks
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan optimize
```

Create your real Coach admin account (do **not** run `db:seed` in production):

```bash
sudo -u www-data php /var/www/lks/artisan tinker --execute="
App\Models\User::create([
  'name' => 'Coach Name',
  'email' => 'coach@smktelkom-pwt.sch.id',
  'password' => 'REPLACE_WITH_UNIQUE_STRONG_PASSWORD',
  'email_verified_at' => now(),
]);
App\Models\Setting::current();
"
```

---

## 6. Install the Grader & Playwright Chromium (`/opt/grader`)

Copy the grader from `/var/www/lks/grader` into `/opt/grader` so `grader` never needs access to `/var/www/lks`:

```bash
sudo rsync -a --delete --exclude node_modules /var/www/lks/grader/ /opt/grader/
sudo chown -R root:lks-grader /opt/grader
sudo chmod -R a+rX /opt/grader
sudo chmod 755 /opt/grader/bin/grade
```

Install grader Node dependencies (`@playwright/test`) and Chromium system libraries:

```bash
cd /opt/grader
sudo npm ci --omit=dev
sudo npx playwright install-deps chromium
```

Install the Chromium browser binary **as user `grader`** so Playwright finds it in `/home/grader/.cache/ms-playwright`:

```bash
sudo -u grader -H bash -c 'cd /opt/grader && npx playwright install chromium'
```

Verify Playwright works as user `grader`:

```bash
sudo -u grader -H /opt/grader/node_modules/.bin/playwright --version
```

---

## 7. Configure `sudoers` for `SubmissionRunner`

Allow `www-data` to invoke **only** `/opt/grader/bin/grade` as `grader` without a password, while preserving only the `GRADER_*` environment variables (never the website's `DB_*` or `APP_KEY`):

```bash
sudo visudo -f /etc/sudoers.d/lks-grader
```

Add the following lines:

```sudoers
Defaults:www-data always_set_home
Defaults:www-data env_keep += "GRADER_DATA_DIR GRADER_DB_CONNECTION GRADER_DB_HOST GRADER_DB_PORT GRADER_DB_DATABASE GRADER_DB_PREFIX GRADER_DB_RANDOMIZE GRADER_DB_USERNAME GRADER_DB_PASSWORD"
www-data ALL=(grader) NOPASSWD: /opt/grader/bin/grade
```

Set strict permissions and validate syntax:

```bash
sudo chmod 440 /etc/sudoers.d/lks-grader
sudo visudo -c
```

Test that `www-data` can execute `/opt/grader/bin/grade` as `grader` (and cannot run any other command):

```bash
sudo -u www-data sudo -n -u grader /opt/grader/bin/grade
# Expected: Usage message from grade CLI (not a sudo password prompt)

sudo -u www-data sudo -n -u grader /bin/ls
# Expected: sudo: a password is required
```

---

## 8. Configure PHP-FPM & Nginx (Upload Limits: 110 MB)

Students may upload up to 50 MB backend ZIP + 50 MB frontend ZIP in one request.

### PHP-FPM Limits
Edit `/etc/php/8.3/fpm/conf.d/99-lks.ini`:

```ini
upload_max_filesize = 64M
post_max_size = 110M
max_execution_time = 120
memory_limit = 256M
```

Restart PHP-FPM:

```bash
sudo systemctl restart php8.3-fpm
```

### Nginx Virtual Host
Create `/etc/nginx/sites-available/lks`:

```nginx
server {
    listen 80;
    server_name _;

    root /var/www/lks/public;
    index index.php;

    client_max_body_size 110M;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_read_timeout 120;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable the site and reload Nginx:

```bash
sudo rm -f /etc/nginx/sites-enabled/default
sudo ln -sf /etc/nginx/sites-available/lks /etc/nginx/sites-enabled/lks
sudo nginx -t && sudo systemctl reload nginx
```

*(Optional HTTPS with a domain)*:

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d your-domain.example
# Then update APP_URL=https://your-domain.example and SESSION_SECURE_COOKIE=true in /var/www/lks/.env
# and run: sudo -u www-data php /var/www/lks/artisan optimize
```

---

## 9. Configure the Single Queue Worker (`systemd`)

Run **strictly one worker** so grading runs never collide on ports `8100` / `8200`.

Create `/etc/systemd/system/lks-worker.service`:

```ini
[Unit]
Description=LKS Training Platform Grading Queue Worker
After=network.target mysql.service

[Service]
User=www-data
Group=lks-grader
WorkingDirectory=/var/www/lks
ExecStart=/usr/bin/php /var/www/lks/artisan queue:work --sleep=3 --tries=1 --timeout=1320
Restart=always
RestartSec=5
KillSignal=SIGTERM
TimeoutStopSec=1350

[Install]
WantedBy=multi-user.target
```

Enable and start the worker:

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now lks-worker
sudo systemctl status lks-worker
```

Check worker logs anytime:

```bash
sudo journalctl -u lks-worker -f
```

---

## 10. Firewall (UFW)

Expose only SSH and HTTP/HTTPS. MySQL (`3306`) and temporary grading ports (`8100`, `8200`) stay bound to `127.0.0.1`:

```bash
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw enable
sudo ufw status
```

---

## 11. First-Run Verification Checklist

1. Open `http://YOUR_SERVER_IP/admin/login` and sign in with your Coach account.
2. Open **Worker Monitor (`/admin/worker`)**:
   - Confirm **Queue Worker Status** turns **Online** within 15 seconds.
3. Open **Event Settings (`/admin/event-settings`)**:
   - Set competition date/time and **Final Deadline** (`Asia/Jakarta` / WIB).
4. Open **Students (`/admin/students`)**:
   - Add your students and record their 8-character access codes (shown once on creation).
5. Open **Modules (`/admin/modules`)**:
   - Upload a module (Soal PDF, Media ZIP, Dump `.sql`, Postman Collection, Playwright Spec, Reference Backend & Reference Frontend).
   - Click **Check module** and confirm `prepare`, `backend_build`, `database`, `endpoint_test`, `frontend_build`, `page_test`, `connection_test`, and `finish` all pass.
   - Confirm **Publish module now** unlocks and publishes the module.
6. Confirm ports `8100` and `8200` are free after grading finishes:
   ```bash
   ss -tulpn | grep -E ':8100|:8200' || echo "Ports 8100 and 8200 are free"
   ```

---

## 12. Updating / Deploying Changes

Wait until no grading run is active in `/admin/worker`, then run:

```bash
cd /var/www/lks
sudo -u www-data git pull origin main
sudo -u www-data composer install --no-dev --optimize-autoloader
sudo -u www-data npm ci
sudo -u www-data npm run build
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan optimize

# Sync any grader changes to /opt/grader
sudo rsync -a --delete --exclude node_modules /var/www/lks/grader/ /opt/grader/
sudo chown -R root:lks-grader /opt/grader
sudo chmod -R a+rX /opt/grader
sudo chmod 755 /opt/grader/bin/grade
cd /opt/grader && sudo npm ci --omit=dev

# Gracefully restart the queue worker
sudo -u www-data php /var/www/lks/artisan queue:restart
```

---

## 13. Daily Backups

Back up `lks_app`, `/var/www/lks/storage/app/private`, and `/var/www/lks/.env` off-server daily (`grading_db` needs no backup). Keep `APP_KEY` safe, because changing it invalidates stored student sessions and access codes.

Example backup script (`/usr/local/bin/lks-backup.sh`):

```bash
#!/usr/bin/env bash
set -euo pipefail
STAMP=$(date +%Y%m%d-%H%M%S)
OUT=/var/backups/lks/$STAMP
mkdir -p "$OUT"
mysqldump --single-transaction lks_app | gzip > "$OUT/lks_app.sql.gz"
tar -czf "$OUT/private-files.tar.gz" -C /var/www/lks/storage/app private
cp /var/www/lks/.env "$OUT/.env"
chmod 600 "$OUT/.env"
```

---

## Troubleshooting

| Symptom | Cause & Fix |
|---|---|
| Worker shows **Offline** | Check `sudo systemctl status lks-worker` and `sudo journalctl -u lks-worker -n 50`. |
| `sudo: a password is required` in terminal log | Verify `/etc/sudoers.d/lks-grader` has `www-data ALL=(grader) NOPASSWD: /opt/grader/bin/grade` and mode `440`. |
| `Access denied` creating `grading_run_...` | Re-run the MySQL `GRANT ALL PRIVILEGES ON \`grading_run\_%\`.* TO 'grader'@'127.0.0.1';` statement and verify `env_keep` in `/etc/sudoers.d/lks-grader`. |
| `Playwright not installed` or missing browser | Run `sudo -u grader -H bash -c 'cd /opt/grader && npx playwright install chromium'` and `sudo npx --prefix /opt/grader playwright install-deps chromium`. |
| File upload rejected over 2 MB | Check PHP `upload_max_filesize = 64M`, `post_max_size = 110M`, and Nginx `client_max_body_size 110M`, then restart `php8.3-fpm` and reload `nginx`. |
| Login/access code session does not stick on HTTP | Keep `SESSION_SECURE_COOKIE=false` in `.env` until HTTPS is enabled. |
