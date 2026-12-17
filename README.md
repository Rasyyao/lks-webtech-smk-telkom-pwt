# LKS Web Technology Training Platform

An automated training, submission, and black-box grading platform built for **LKS Web Technology** preparation (SMK Telkom Purwokerto). One Laravel website and one isolated Node.js grader run on a single Linux server without Docker or Redis.

For full Ubuntu Linux production deployment instructions, see **[SERVER_SETUP.md](SERVER_SETUP.md)**.

---

## Core Capabilities

### Student Portal (No Account Required)
- **Live Event Countdown & Ongoing Module**: Server-driven countdown (`Asia/Jakarta` / WIB) to competition day and final deadline, plus automatic module unlock/close schedule.
- **Training Timeline & Calendar**: Interactive monthly calendar showing coach-managed daily assignments and milestones without exposing unopened modules.
- **Participants Today**: Displays daily submission check-in status (submitted vs not yet submitted today) without exposing scores or rankings.
- **Access Code Sessions**: 8-character coach-issued access codes remembered for 30 days with rate-limiting and instant revocation.
- **ZIP Submissions & Live Check Page**: Upload backend ZIP (Laravel), frontend ZIP (Vue + Vite), or both (up to 50 MB each). Tracks grading stages live and displays every passed/failed check, expected vs received message, build log, screenshots, and coach hints (never test source code or other students' results).

### Coach Panel (`/admin`)
- **Dashboard & Standings**: Live queue worker health, submission metrics, combined standings, and quick timeline/file actions.
- **Module Builder & Publish Gate**: Upload Soal & Design PDF, Media Package ZIP, Database Dump (`.sql`), private Postman v2.1 collection (with optional sanitized public student copy), private Playwright spec (`.spec.ts`), and private reference backend/frontend ZIPs. Publishing is locked until the automated **Module Check** scores 100/100 on all configured parts, passes `@connection`, and has valid weights and schedule.
- **Worker & Grading Monitor (`/admin/worker`)**: Real-time queue health, score breakdown, searchable/filterable endpoint & Playwright check results, formatted + raw working terminal, tabbed stage logs, and one-click Publish Readiness checklist.
- **Code Review & Student Comparison (`/admin/submissions/{id}/code`)**: Git-style file tree browser with syntax highlighting, unified diff against reference solution / previous attempts / peers, side-by-side student comparison, and inline coach review notes.
- **Design Rating, Score Override & Reports**: 1-5 design rating (85% automated frontend + 15% design), audited score overrides, student progress charts, coach-only leaderboard, and downloadable PDF/CSV reports.

---

## Architecture Overview

```text
Browser ──▶ Laravel Website (www-data) ──▶ MySQL (lks_app)
                   │
                   ▼
            Database Queue (1 worker: php artisan queue:work)
                   │
                   │  sudo -n -u grader /opt/grader/bin/grade <submission_id>
                   ▼
            Node.js Grader (grader) ──▶ MySQL (ephemeral grading_run_<id>_<hex>)
                   │
                   ├── Stage 1: prepare         (ZIP safety check & auto-unwrap)
                   ├── Stage 2: backend_build   (composer install + clean grader .env)
                   ├── Stage 3: database        (create fresh DB & import dump.sql via PDO)
                   ├── Stage 4: endpoint_test   (PHP server :8100 + Postman v2.1 runner)
                   ├── Stage 5: frontend_build  (npm ci + vite build + SPA server :8200)
                   ├── Stage 6: page_test       (Playwright against reference backend :8100)
                   ├── Stage 7: connection_test (Playwright @connection against student backend)
                   └── Stage 8: finish          (write result.json, drop ephemeral DB, cleanup)
```

### Security & Scoring Rules
- **Strict Process Isolation**: In production, student code always runs as the unprivileged `grader` Linux user via `sudo -n -u grader /opt/grader/bin/grade <id>`. Student processes receive a minimal environment and never inherit the website's `.env` or connect to `lks_app`.
- **Single Source of Truth for Scores**: The grader only reports raw pass/fail check outcomes in `result.json`. Every score formula lives in `App\Services\Grading\ScoreCalculator`.
- **Student Errors vs System Errors**: A system error (e.g. database unavailable or broken module dump) sets `status = system_error` and never saves a score.

---

## Tech Stack

| Layer | Technology |
|---|---|
| Web Application | PHP 8.3+, Laravel 13, Livewire 4, Tailwind CSS 4, Vite, SweetAlert2, Highlight.js |
| Database & Queue | MySQL 8 (app DB `lks_app` + isolated ephemeral grading DBs), Laravel database queue |
| Grader CLI | Node.js 20+ (ESM), built-in Postman v2.1 runner (or Newman), Playwright + Chromium |
| Reports | Dompdf (PDF) & native CSV |

---

## Local Development Setup (macOS / Linux)

### Prerequisites
- PHP `>= 8.3` with `pdo_mysql`, `zip`, `mbstring`, `xml`, `curl`, `bcmath`
- Composer `>= 2.6`
- Node.js `>= 20` and `npm`
- MySQL `>= 8.0` running locally (`127.0.0.1:3306`)
- `unzip` CLI installed

### 1. Clone & Install Dependencies

```bash
git clone https://github.com/Rasyyao/lks-webtech-smk-telkom-pwt.git
cd lks-webtech-smk-telkom-pwt

composer install
npm install
npm run build
```

### 2. Install Grader & Playwright (for Frontend/Connection Grading)

```bash
cd grader
npm install
npx playwright install chromium
cd ..
```

### 3. Configure Environment & Database

Create a local MySQL database (for example `lks_app`), then copy `.env.example` to `.env`:

```bash
cp .env.example .env
php artisan key:generate
```

Update your `.env` database credentials:

```dotenv
APP_ENV=local
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lks_app
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=database

# Local development defaults (no Linux grader user required locally):
GRADER_USE_SUDO=false
GRADER_DB_CONNECTION=mysql
GRADER_DB_HOST=127.0.0.1
GRADER_DB_PORT=3306
GRADER_DB_USERNAME=root
GRADER_DB_PASSWORD=
```

> **Tip (Upload Size Limit):** Make sure your local `php.ini` sets `upload_max_filesize = 64M` and `post_max_size = 110M` so 50 MB ZIPs and large PDFs upload cleanly.

Run migrations and seed local sample data:

```bash
php artisan migrate
php artisan db:seed
```

Local seeded credentials (dev only):
- **Coach login (`/admin/login`)**: `coach@lks.local` / `password`
- **Student access codes**: `LOCAL001`, `LOCAL002`, `LOCAL003`

### 4. Start the App & Queue Worker

Run the web server and the single queue worker in separate terminals:

```bash
# Terminal 1: Laravel app
php artisan serve

# Terminal 2: Single grading queue worker (required for grading & module checks)
php artisan queue:work --tries=1 --timeout=1320
```

Open `http://127.0.0.1:8000` (student portal) or `http://127.0.0.1:8000/admin` (coach panel).

---

## Creating & Publishing a Module

1. Set the **Final Deadline** in **Coach Panel -> Event Settings**.
2. Create a new module in **Coach Panel -> Modules -> New module** with opening/closing schedule (WIB) and backend/frontend weights totaling `100%`.
3. Upload student materials: **Soal & Design (PDF)**, **Media Package (ZIP)**, and **Database Dump (`.sql`)**.
4. Import grading suites under **Test Suites & Item Weights**:
   - **Postman v2.1 Collection (`.json`)**: Check *"Also publish student-ready Postman collection"* to automatically give students a sanitized collection with grading scripts stripped.
   - **Playwright Spec (`.spec.ts`)**: Uses `[F#]` for frontend tests and `[C#]` with `{ tag: '@connection' }` for connection tests.
5. Upload private **Reference Backend (ZIP)** and **Reference Frontend (ZIP)**.
6. Click **Check module** and inspect results in **Worker Monitor (`/admin/worker`)**.
7. Once all 5 Publish Readiness checks turn green, click **Publish module now**.

---

## Running Tests

### Laravel Website Tests & Code Style
```bash
./vendor/bin/pint --test
php artisan test
```

### Node.js Grader Tests
```bash
node --test grader/test/grader.test.js
```

Manual standalone grader run (for debugging a module without Laravel):
```bash
./grader/bin/grade --backend path/to/backend.zip --frontend path/to/frontend.zip --module path/to/module-dir
```

---

## Production Deployment

See **[SERVER_SETUP.md](SERVER_SETUP.md)** for the complete Ubuntu Linux server installation, MySQL isolation, `sudoers`, Nginx, PHP-FPM, Playwright Chromium, systemd worker, firewall, and backup guide.
