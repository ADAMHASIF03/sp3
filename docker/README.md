# Docker deployment — E-Soal Selidik

Production stack: nginx → PHP-FPM 8.3 (+ Chromium for Browsershot) → MariaDB 11.4 + Redis 7,
with separate queue and scheduler containers built from the same image.

**What the host machine needs: Docker Engine and the Compose plugin. Nothing else.**
No PHP, no nginx, no MariaDB, no Node, no Composer. Every one of those lives inside
the images. A bare Ubuntu 24.04 server is a perfectly good — in fact preferable —
target, because nothing is already holding port 80.

---

## 1. Code prerequisites — already done

Two application changes were needed before this stack could work. Both are in the
repo now; this section is kept as a record of *why*, not as a to-do.

- **`config/services.php`** carries a `browsershot` block reading
  `BROWSERSHOT_CHROME_PATH`, `BROWSERSHOT_NODE_PATH`, `BROWSERSHOT_NO_SANDBOX`
  and `BROWSERSHOT_TIMEOUT`.
- **`app/Support/ReportPdf.php`** centralises the Browsershot configuration, and
  the three `exportToPdf()` methods (`SubjectScore.php`,
  `Admin/Report/ViewReport.php`, `Lecturer/FacultyViewReport.php`) call
  `ReportPdf::fromHtml($html)` rather than building a `Browsershot` instance.

Chrome's setuid sandbox needs `CAP_SYS_ADMIN`, which Docker's default seccomp
profile denies. Without `->noSandbox()` every export fails with a `Target closed` /
`Failed to launch the browser process` error that looks nothing like a permissions
problem. Browsershot also will not find `/usr/bin/chromium` on its own.

---

## 2. The environment file

**The `.env` is not in the image and not in git** (`.gitignore` excludes `.env`,
`.env.docker` and `.env.production`). Compose mounts it read-only at runtime so
secrets never get baked into a layer. This means a fresh clone on a new server has
no `.env` at all — you create it there, by hand, once.

Start from `.env.production.example` and fill in every `CHANGEME`:

```bash
cp .env.production.example .env
php artisan key:generate        # or: docker compose run --rm app php artisan key:generate
```

The values that break things if you miss them:

| Variable | Value | Why |
|---|---|---|
| `DB_HOST` | `mariadb` | Compose service name, not `127.0.0.1` |
| `REDIS_HOST` | `redis` | Same |
| `DB_ROOT_PASSWORD` | *(set one)* | Read by compose to initialise the DB volume. Empty → MariaDB refuses to start and the whole stack never comes up. |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` | `APP_DEBUG=true` in production leaks your env vars on any 500 |
| `BROWSERSHOT_CHROME_PATH` | `/usr/bin/chromium` | Container path, not your Herd path |

Redis is the default for sessions, cache and queue. The `redis` PHP extension is
compiled into the image (`pecl install redis` in `docker/Dockerfile`) — it is not
bundled with PHP, and without it every request dies with *"Please make sure the PHP
Redis extension is installed and enabled"*. If you ever strip that build step, you
must either add `predis/predis` via Composer and set `REDIS_CLIENT=predis`, or move
the three drivers back to `database`.

---

## 3. Testing locally on Docker Desktop (Windows)

`.env.docker` is the local test env — `APP_ENV=local`, throwaway passwords, service
hostnames already correct. It keeps your Herd `.env` untouched.

```powershell
docker compose --env-file .env.docker build      # 5-15 min first time
docker compose --env-file .env.docker up -d
docker compose --env-file .env.docker logs -f app
```

`--env-file` is a **compose-level flag — it goes before the subcommand**. Omit it and
compose reads `.env` (your Herd config: `DB_HOST=127.0.0.1`, no `DB_ROOT_PASSWORD`)
and MariaDB will refuse to initialise.

Verify in this order — each step catches a different class of failure:

```powershell
docker compose --env-file .env.docker ps                      # all services healthy
docker compose --env-file .env.docker exec app php -m | Select-String redis
curl.exe -I http://127.0.0.1:8080/up                          # expect 200

# Redis actually reachable, not merely present as an extension
docker compose --env-file .env.docker exec app php artisan tinker --execute `
  "Cache::put('t','ok',60); echo Cache::get('t');"

# The real test — Browsershot/Chromium
docker compose --env-file .env.docker exec app php artisan tinker --execute `
  "echo strlen(App\Support\ReportPdf::fromHtml('<h1>ok</h1>'));"
```

A byte count from the last one means PDF export works. Then open
`http://localhost:8080` and log in — session handling through Redis is the thing
curl will not exercise.

Teardown: `docker compose --env-file .env.docker down -v`. The `-v` wipes the DB
volume, which is what you want between clean local runs and never what you want on
the server.

**Two Windows-only artifacts.** MariaDB logs a warning that it is ignoring
`my.cnf` as world-writable — a Docker Desktop bind-mount quirk, so your local run
uses MariaDB defaults rather than the tuning in `docker/mariadb/my.cnf`. This does
not happen on Linux. Line endings are already handled by `* text=auto eol=lf` in
`.gitattributes`, so `entrypoint.sh` will not hit the CRLF `exec format error`.

### What a green local run does and does not prove

It proves the image is correct and the application boots, connects, renders PDFs
and serves requests. That is most of the deployment risk.

It does not prove: your production `.env` is right (it is a different file, never
executed locally); capacity under a 200–300 user burst; that migrations survive
contact with populated tables; or anything outside the containers — TLS, firewall,
DNS, backups. Architecture matters too: an x86-64 image will not run on an ARM
server.

---

## 4. Deploying to a bare server

On a fresh Ubuntu 24.04 box with nothing installed:

```bash
# Docker Engine + Compose plugin (official convenience script)
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker $USER && newgrp docker

sudo apt-get install -y git
git clone <repo> /srv/lecturer-evaluation-app
cd /srv/lecturer-evaluation-app

cp .env.production.example .env
nano .env                       # fill in every CHANGEME
mkdir -p backups

docker compose build            # pulls base images, runs composer + npm
docker compose up -d
docker compose logs -f app
```

Then run the same verification checklist from section 3, dropping `--env-file`
(production reads `.env`) and swapping PowerShell syntax for bash.

**`docker compose build` needs outbound internet** — it pulls base images from
Docker Hub and downloads Composer and npm packages. If BTM's on-prem server has no
egress or sits behind a proxy, building there will fail. The fix is to build in CI
(GitHub Actions), push tagged images to a registry, and have the server only
`docker compose pull && docker compose up -d`. That is the better pattern regardless,
because it makes rollback a re-tag rather than a rebuild.

**TLS certificate (from BTM).** The `web` container is the public edge: BTM
forwards ports 80 and 443 to it, port 80 only redirects to HTTPS, and nginx serves
the certificate BTM issues for `sp3.uis.edu.my`. It lives on the host, outside the
repo, and is mounted read-only into `web`:

```
/srv/esoalselidik/certs/fullchain.pem   server certificate, then the intermediate(s)
/srv/esoalselidik/certs/privkey.pem     its private key
```

BTM usually hands over three files: the certificate (`.crt`), the CA's
intermediate or "bundle" (`.crt` / `.ca-bundle`) and the key (`.key`). nginx wants
the certificate and intermediates in **one** file, the server certificate first:

```bash
sudo mkdir -p /srv/esoalselidik/certs
cat sp3_uis_edu_my.crt intermediate.crt | sudo tee /srv/esoalselidik/certs/fullchain.pem >/dev/null
sudo cp sp3_uis_edu_my.key /srv/esoalselidik/certs/privkey.pem
sudo chmod 600 /srv/esoalselidik/certs/privkey.pem

# Check before nginx sees it: dates, name, and that the key belongs to the certificate.
openssl x509 -noout -subject -enddate -in /srv/esoalselidik/certs/fullchain.pem
openssl x509 -noout -checkhost sp3.uis.edu.my -in /srv/esoalselidik/certs/fullchain.pem
docker compose run --rm --no-deps -T web nginx -t
```

**Renewal.** A purchased certificate is not renewed automatically. Put the expiry
date in a calendar, ask BTM for the new one a month before, replace both files the
same way, then `docker compose exec web nginx -s reload` (or wait — `web` reloads
every 6 hours). The deploy workflow refuses to deploy with a missing, expired or
wrong-name certificate, and warns from 30 days before expiry.

Missing the intermediate is the classic mistake: browsers on a laptop often still
work (they cache intermediates), while phones and `curl` fail with "unable to get
local issuer certificate". Test with `curl -I https://sp3.uis.edu.my` from a
machine outside the campus network.

---

## 5. Deploying an update

```bash
git pull
docker compose build
docker compose up -d          # recreates changed containers, keeps volumes
```

Note `opcache.validate_timestamps=0`: compiled bytecode is cached until the
container restarts. Editing a file inside a running container does nothing. That is
intentional for immutable deploys, and confusing exactly once.

---

## 6. Backups

Volumes are not backups. Two layers:

**Snapshots** — weekly, from the hosting control panel.

**Nightly dump** — the `mariadb` service mounts `./backups`:

```bash
# /etc/cron.d/esoalselidik-backup on the host
0 2 * * * root cd /srv/lecturer-evaluation-app && \
  docker compose exec -T mariadb sh -c \
  'mariadb-dump --single-transaction -u root -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"' \
  | gzip > backups/db-$(date +\%F).sql.gz && \
  find backups -name 'db-*.sql.gz' -mtime +14 -delete
```

Then push `backups/` to object storage with `rclone`. A backup on the same box as
the database protects you from a bad migration, not from losing the box.

**Restore drill — do this once, before go-live, not during an incident:**

```bash
gunzip < backups/db-2026-08-27.sql.gz | \
  docker compose exec -T mariadb mariadb -u root -p"$DB_ROOT_PASSWORD" "$DB_DATABASE"
```

---

## 7. Sizing

The committed configs are tuned for **2 vCPU / 4 GB**:

| | |
|---|---|
| 20 PHP-FPM workers × ~80 MB | ~1.6 GB |
| MariaDB buffer pool | 1.0 GB |
| Redis + nginx + OS | ~0.6 GB |
| **Total** | **~3.2 GB of 4 GB** |

**For the 4 vCPU / 8 GB target, three edits then rebuild:**

| File | Setting | From | To |
|---|---|---|---|
| `docker/php/www.conf` | `pm.max_children` | 20 | 40 |
| `docker/mariadb/my.cnf` | `innodb_buffer_pool_size` | 1G | 2G |
| `docker/mariadb/my.cnf` | `max_connections` | 100 | 150 |

`max_connections` must stay comfortably above `pm.max_children` plus the queue and
scheduler containers plus your own sessions.

**The thing that will actually bite you** is not web traffic — it is Browsershot.
Each PDF spawns a Chromium at 150–300 MB. The `queue` service runs exactly one
worker for that reason; scaling it to 4 on a small box invites the OOM killer, which
usually takes MariaDB with it because it is the largest process. If exports back up,
add RAM before adding workers.

---

## 8. Housekeeping

Delete the old root `Dockerfile` (`php:8.2-apache`). It predates this setup, is
excluded by `.dockerignore` and referenced by nothing — but it has no OPcache, no
Chromium (so PDF export cannot work in it), and uses mod_php rather than PHP-FPM.
Leaving it there is an invitation to build the wrong image.
