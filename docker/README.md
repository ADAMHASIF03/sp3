# Docker deployment — E-Soal Selidik

Production stack: nginx → PHP-FPM 8.3 (+ Chromium for Browsershot) → MariaDB 11.4 + Redis 7,
with separate queue and scheduler containers from the same image.

---

## 1. What to change in your code first

Two changes are required before this works. Neither affects your Herd setup.

### a. `config/services.php`

Add:

```php
'browsershot' => [
    'chrome_path' => env('BROWSERSHOT_CHROME_PATH'),
    'node_path'   => env('BROWSERSHOT_NODE_PATH'),
    'no_sandbox'  => (bool) env('BROWSERSHOT_NO_SANDBOX', false),
    'timeout'     => (int) env('BROWSERSHOT_TIMEOUT', 120),
],
```

### b. The three `exportToPdf()` methods

`app/Support/ReportPdf.php` (included) centralises the Browsershot config. In
`SubjectScore.php`, `Admin/Report/ViewReport.php` and
`Lecturer/FacultyViewReport.php`, replace:

```php
$pdf = Browsershot::html($html)
    ->format('A4')
    ->margins(10, 10, 10, 10)
    ->portrait()
    ->showBackground()
    ->pdf();
```

with:

```php
$pdf = ReportPdf::fromHtml($html);
```

and swap the `use Spatie\Browsershot\Browsershot;` import for
`use App\Support\ReportPdf;`.

**Why this is not optional:** Chrome's setuid sandbox needs `CAP_SYS_ADMIN`,
which Docker's default seccomp profile denies. Without `->noSandbox()` every
export fails with a `Target closed` / `Failed to launch the browser process`
error that looks nothing like a permissions problem. Browsershot also won't
find `/usr/bin/chromium` on its own.

---

## 2. Set up the environment file

```bash
cp .env .env.backup
# then merge the values from .env.docker.example into .env
```

The three that break things if you miss them:

| Variable | Value | Why |
|---|---|---|
| `DB_HOST` | `mariadb` | Compose service name, not `127.0.0.1` |
| `REDIS_HOST` | `redis` | Same |
| `DB_ROOT_PASSWORD` | *(new)* | Read by compose to initialise the DB volume |

---

## 3. Build and start

```bash
docker compose build
docker compose up -d
docker compose logs -f app
```

First boot runs migrations (`RUN_MIGRATIONS=true`). The app listens on
`127.0.0.1:8080` — deliberately not public. See TLS below.

Verify:

```bash
curl -I http://127.0.0.1:8080/up          # Laravel health route → 200
docker compose exec app php -v            # 8.3, opcache enabled
docker compose exec app chromium --version
docker compose exec app php artisan tinker --execute \
  "file_put_contents('/tmp/t.pdf', App\Support\ReportPdf::fromHtml('<h1>ok</h1>')); echo filesize('/tmp/t.pdf');"
```

That last one is the real test. If it prints a byte count, Browsershot works.

---

## 4. TLS

The `web` container speaks plain HTTP on loopback only. Put a terminator in
front — Caddy is the least work:

```
your-domain.edu.my {
    reverse_proxy 127.0.0.1:8080
}
```

Then in `bootstrap/app.php`, tell Laravel to trust it — otherwise
`URL::forceScheme('https')` in your `AppServiceProvider` fights with a
request Laravel still thinks is HTTP, and you get redirect loops:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->trustProxies(at: '*');
})
```

`at: '*'` is safe **only** because nothing but your terminator can reach port
8080. If you ever expose `web` directly, narrow it to the proxy's IP.

---

## 5. Deploying an update

```bash
git pull
docker compose build
docker compose up -d          # recreates changed containers, keeps volumes
```

Rollback is re-tagging the previous image and running `up -d` again — the
reason to build images in CI and tag them by commit SHA rather than `latest`.

Note `opcache.validate_timestamps=0`: compiled bytecode is cached until the
container restarts. Editing a file inside a running container does nothing.
That's intentional for immutable deploys, and confusing exactly once.

---

## 6. Backups

Volumes are not backups. Two layers:

**Droplet snapshots** — DigitalOcean control panel, weekly. ~$1.20/month.

**Nightly dump** — the `mariadb` service mounts `./backups`:

```bash
# /etc/cron.d/esoalselidik-backup on the host
0 2 * * * root cd /srv/lecturer-evaluation-app && \
  docker compose exec -T mariadb sh -c \
  'mariadb-dump --single-transaction -u root -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"' \
  | gzip > backups/db-$(date +\%F).sql.gz && \
  find backups -name 'db-*.sql.gz' -mtime +14 -delete
```

Then push `backups/` to Spaces or S3 with `s3cmd`/`rclone`. A backup on the
same droplet as the database protects you from a bad migration, not from
losing the droplet.

**Restore drill — do this once, before go-live, not during an incident:**

```bash
gunzip < backups/db-2026-08-27.sql.gz | \
  docker compose exec -T mariadb mariadb -u root -p"$DB_ROOT_PASSWORD" "$DB_DATABASE"
```

---

## 7. Sizing notes

Tuned for **2 vCPU / 4 GB** ($18/mo). Memory budget:

| | |
|---|---|
| 20 PHP-FPM workers × ~80 MB | ~1.6 GB |
| MariaDB buffer pool | 1.0 GB |
| Redis + nginx + OS | ~0.6 GB |
| **Total** | **~3.2 GB of 4 GB** |

**For 4 vCPU / 8 GB:** `pm.max_children = 40` in `docker/php/www.conf`,
`innodb_buffer_pool_size = 2G` and `max_connections = 150` in
`docker/mariadb/my.cnf`. Rebuild.

Since DigitalOcean moved to per-second billing in January 2026 and CPU/RAM
resizes are reversible (disk resizes are not), you can run 2/4 year-round and
resize to 4/8 for evaluation windows. About a minute of downtime each way.

**The one thing that will bite you** is not web traffic — it's Browsershot.
Each PDF spawns a Chromium at 150–300 MB. The `queue` service runs exactly one
worker for that reason; scaling it to 4 on a 4 GB box invites the OOM killer,
which usually takes MariaDB with it because it's the largest process. If
exports back up, add RAM before adding workers.

---

## 8. Once this works

Delete the old root `Dockerfile`. It has no `.dockerignore` (so it bakes your
`.env` into a layer), no OPcache, no Chromium — the PDF export cannot work in
it — and uses mod_php rather than PHP-FPM.
