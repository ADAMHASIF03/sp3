# E-Soal Selidik — what to do locally vs on the server

Two phases, deliberately separated the way you asked:

- **Phase A — local.** Everything that lives in git. Finish it, test it, push it.
- **Phase B — server.** Clone the finished repo, then configure the machine.

Nothing in Phase B edits application code. If you find yourself editing a `.php`
or a `docker-compose.yml` on the server, that change belongs in Phase A and will
be lost on the next deploy.

---

# PHASE A — LOCAL (Herd, Windows)

## A1. Add the new files

| File | Purpose |
|---|---|
| `app/Jobs/ExportReportPdf.php` | Renders the PDF on the `reports` queue |
| `app/Support/ReportExport.php` | Export lifecycle: cache key, path, status, ownership |
| `app/Livewire/Concerns/ExportsReportPdf.php` | The shared export interaction |
| `app/Http/Controllers/ReportDownloadController.php` | Authorized download |
| `app/Console/Commands/PruneReportExports.php` | Stops `storage/app/exports` growing forever |
| `tests/Feature/Performance/ReportExportIsQueuedTest.php` | Guards the no-Browsershot-in-a-request rule |
| `tests/Feature/Security/ReportDownloadAuthorizationTest.php` | IDOR guard on the download route |

## A2. Run the tests FIRST — they must fail

CLAUDE.md: *"Write a test that FAILS against the current code — verify it fails first."*

```bash
php artisan test --filter=ReportExportIsQueued
```

Expect failures on *"queues the export instead of rendering inline"* and
*"puts the job on the reports queue"*. Nothing is dispatched yet, so
`Queue::assertPushed` finds nothing. If these pass before you change anything,
the test is wrong — stop and tell me.

## A3. `app/Livewire/Admin/Report/ViewReport.php`

Add the import:

```php
use App\Livewire\Concerns\ExportsReportPdf;
```

Remove these two — they were only used by the old inline export:

```php
use App\Support\ReportPdf;
use Illuminate\Support\Facades\Log;
```

Use the trait:

```php
class ViewReport extends Component
{
    use ExportsReportPdf;
```

Change `buildReportData()` from `private` to `protected` (line 145) so the
trait and subclasses can reach it:

```php
protected function buildReportData(): array
```

**Delete the whole `exportToPdf()` method** (lines 193–222). The trait replaces it.

## A4. `app/Livewire/Lecturer/FacultyViewReport.php`

Same import, same trait, same deletion of `exportToPdf()`. Then add the
authorization hook, because this component has an access rule and the admin one
does not:

```php
/**
 * The export must enforce the same rule as viewing.
 * DepartmentViewReport overrides ensureAuthorized() with the HOD check, so it
 * inherits the protection here for free.
 */
protected function ensureExportAuthorized(): void
{
    $this->ensureAuthorized();
}
```

`DepartmentViewReport` needs **no changes** — it extends `FacultyViewReport`, and
its `buildReportData()` override (which adds `departmentName` and `facultyName`)
still runs, because the trait calls `$this->buildReportData()` on the instance.

## A5. `routes/web.php`

```php
use App\Http\Controllers\ReportDownloadController;

Route::middleware('auth')->group(function () {
    Route::get('/reports/export/{export}', ReportDownloadController::class)
        ->name('reports.export.download');
});
```

Put it inside whatever `auth` group you already have rather than creating a
second one. The controller does the object-level check; `auth` only stops guests.

## A6. Blade — the two report views

`resources/views/livewire/admin/report/view-report.blade.php` and
`resources/views/livewire/lecturer/faculty-view-report.blade.php`.

Near your existing export button:

```blade
@if ($exportStatus === 'queued')
    {{-- wire:poll only exists while a render is in flight, so an idle
         report page makes no extra requests. --}}
    <div wire:poll.2s="checkExport" class="skydash-card flex items-center gap-2 text-sm">
        <span class="animate-pulse">Menjana laporan…</span>
    </div>
@elseif ($exportStatus === 'failed')
    <div class="skydash-card text-sm text-red-600">
        {{ $exportMessage }}
        <button type="button" wire:click="dismissExport" class="underline ml-2">Tutup</button>
    </div>
@endif
```

And once per view, the redirect listener:

```blade
@script
<script>
    $wire.on('report-export-ready', ({ url }) => {
        window.location.href = url;
    });
</script>
@endscript
```

The PDF is fetched by the browser from the download route, so it never travels
inside a Livewire response — a 3 MB file doesn't ride along in a component update.

Consider disabling the export button while `$exportStatus === 'queued'`; the trait
already ignores a second dispatch, but a greyed-out button explains why.

## A7. Schedule the prune — `routes/console.php`

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('reports:prune-exports')->hourly();
```

The `scheduler` container runs `schedule:work`, so this needs no cron on the host.

## A8. Check `config/services.php`

`ReportPdf` reads `config('services.browsershot.*')`. Confirm this block exists —
if it doesn't, Chromium won't launch in the container:

```php
'browsershot' => [
    'chrome_path' => env('BROWSERSHOT_CHROME_PATH'),
    'node_path'   => env('BROWSERSHOT_NODE_PATH'),
    'no_sandbox'  => env('BROWSERSHOT_NO_SANDBOX', false),
    'timeout'     => env('BROWSERSHOT_TIMEOUT', 120),
],
```

## A9. Docker + CI files

| File | Action |
|---|---|
| `docker-compose.yml` | Replace |
| `docker/nginx/default.conf` | Replace |
| `.env.example` | Add — **commit it**, `tests.yml` needs it |
| `.github/workflows/deploy.yml` | Add |

Two one-line tuning edits for the 4 vCPU / 8 GB server:

```
docker/php/www.conf:26       pm.max_children = 20          →  40
docker/mariadb/my.cnf:15     innodb_buffer_pool_size = 1G  →  2G
```

And `.github/workflows/tests.yml` still needs fixing — it has no database
service but `phpunit.xml` sets `DB_CONNECTION=mysql`, PHP is 8.4 against a 8.3
runtime, and `lint.yml` runs `pint` without `--test` so it rewrites files and
always passes. Say the word and I'll send those.

## A10. Verify locally

Run a worker in a second terminal — without it the job queues and nothing happens,
which looks exactly like the bug you're fixing:

```bash
php artisan queue:work --queue=reports,default
```

Then:

```bash
php artisan test
./vendor/bin/pint --test
./vendor/bin/phpstan analyse
```

Click Export on an admin report and on a HOD report. You want: toast →
"Menjana laporan…" → the PDF downloads. Check the worker terminal shows
`ExportReportPdf` on the `reports` queue.

Then try the IDOR by hand — log in as a different lecturer and open the URL from
the first user's download. It must 404, not 403.

## A11. Commit and push

```bash
git checkout -b feat/queued-pdf-export
git add .
git commit -m "Move report PDF rendering to the reports queue"
git push -u origin feat/queued-pdf-export
```

Before merging to `main`, resolve the **history mismatch between `main` and
`development`** you flagged earlier. `deploy.yml` triggers on push to `main`, so
a messy merge there becomes a messy deploy.

---

# PHASE B — SERVER (172.17.1.59)

Do not start until Phase A is pushed and green.

## B0. Finish the hardening leftovers

```bash
getent passwd deploy || sudo adduser --disabled-password --gecos "" deploy
sudo usermod -aG docker deploy adminis
sudo cat /etc/ssh/sshd_config.d/50-cloud-init.conf   # neutralise if it re-enables passwords
echo 'vm.swappiness=10' | sudo tee /etc/sysctl.d/99-swappiness.conf && sudo sysctl --system
# comment out the plain "${distro_id}:${distro_codename}" origin in 50unattended-upgrades
```

## B1. Waiting on BTM

Nothing below B3 works without these:

1. Public **A record** for `sp3.uis.edu.my`
2. **NAT/port-forward 80 and 443** → `172.17.1.59` (port 80 only redirects to HTTPS)
3. **Not** port 22 — SSH stays campus-only
4. Confirm `10.211.0.0/16` and `10.212.0.0/16` are unused
5. The **TLS certificate** for `sp3.uis.edu.my`: certificate, intermediate bundle and private key

## B2. Directories and secrets

```bash
sudo mkdir -p /srv/esoalselidik/backups
sudo chown -R deploy:deploy /srv/esoalselidik
sudo chmod 700 /srv/esoalselidik
```

Clone as `deploy`, then:

```bash
cp .env.example /srv/esoalselidik/.env
chmod 600 /srv/esoalselidik/.env
nano /srv/esoalselidik/.env
```

Fill in: `APP_KEY` (generate below), `DB_PASSWORD`, `DB_ROOT_PASSWORD`, the
`MAIL_*` block for the UIS Google Workspace account, `ADMIN_SEED_*`. Confirm
`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://sp3.uis.edu.my`.

```bash
cp /srv/esoalselidik/.env .env
docker compose run --rm app php artisan key:generate --show   # paste into BOTH copies
```

**This file never enters git and is never re-pushed.** `git pull` doesn't touch
it. You edit it only when a secret changes. The deploy workflow copies it from
`/srv/esoalselidik/.env` into the workspace on every run, because the runner
git-cleans between deploys.

## B3. TLS

Put BTM's certificate in `/srv/esoalselidik/certs` (`fullchain.pem` + `privkey.pem`)
and check it, as in `docker/README.md` → **TLS certificate (from BTM)**. nginx
will not start without it, and the deploy workflow stops before touching anything
if it is missing, expired or for the wrong name.

## B4. First boot

```bash
docker compose build
docker compose run --rm app php artisan migrate --force
docker compose run --rm app php artisan db:seed --class=AdminSeeder --force
docker compose up -d
docker compose ps
```

Migrations build the schema and run on **every** deploy — Laravel skips ones
already applied, so it's a no-op when nothing changed. CSV import loads the data,
through the UI, after this.

## B5. The GitHub Actions runner

```bash
sudo -u deploy -i
mkdir -p ~/actions-runner && cd ~/actions-runner
# download + configure per GitHub → Settings → Actions → Runners
./config.sh --url https://github.com/<org>/<repo> --token <TOKEN> \
            --labels self-hosted,linux,x64,sp3 --unattended
sudo ./svc.sh install deploy && sudo ./svc.sh start
```

The runner polls GitHub **outbound**, so nothing reaches the server from the
internet — no SSH key in GitHub, no inbound port 22. That's why sshd stays
campus-only.

⚠️ **Only ever attach a self-hosted runner to a private repository.** On a public
repo, anyone's pull request can run arbitrary code on this box.

## B6. Verify

```bash
curl -sI https://sp3.uis.edu.my | head -1        # HTTP/2 200
curl -sI http://sp3.uis.edu.my | head -1         # 301
docker compose exec queue ps aux | grep queue:work
docker compose logs -f queue                      # then click Export in the UI
```

That last one is the real check for the bug you're fixing: you want to see
`ExportReportPdf` processed on the `reports` queue.

Then confirm the firewall still holds and the DB port is not exposed:

```bash
sudo ufw status verbose
sudo ss -tulpn | grep -E ':3306|:6379'   # must be EMPTY
```

## B7. Backups

`deploy.yml` dumps before every deploy, but that only covers deploy days. Add a
nightly dump as `deploy`:

```bash
crontab -e
```

```
0 2 * * * cd /srv/esoalselidik/repo && docker compose exec -T mariadb sh -c 'exec mariadb-dump --single-transaction --quick --routines -u root -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"' | gzip > /srv/esoalselidik/backups/nightly-$(date +\%F).sql.gz && find /srv/esoalselidik/backups -name 'nightly-*.sql.gz' -mtime +14 -delete
```

**Then test a restore into a scratch database.** An untested backup is a guess,
and 17,555 enrollment pairings are not something you want to re-import under
pressure. Ask BTM whether the VM is also snapshotted — belt and braces.

---

## Deploys after this

```
git push origin main  →  runner wakes  →  backup  →  build  →  migrate  →  up -d  →  health check
```

Rollback, if a deploy goes bad:

```bash
docker tag esoalselidik/app:<previous-sha> esoalselidik/app:latest
docker tag esoalselidik/web:<previous-sha> esoalselidik/web:latest
docker compose up -d
```

Images roll back cleanly. **Migrations do not** — that's what the pre-deploy dump
is for, and why migrations are an explicit step that stops the deploy on failure
while the old containers keep serving.
