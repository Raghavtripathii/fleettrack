# FleetTrack deployment — Render + TiDB Cloud Starter
Base: GitHub main commit 4dda2bd33af5feb73afad237a03cdafcbca93e53.
This is a release candidate, not a verified cloud deployment. PHP, Composer and Docker were not available in the review environment. Run the gates below before merging.

## Preserve current work
The maintainer reports that all 18 migrations are applied and TLS was verified locally. Keep the current TiDB database, CA certificate and data. Never drop/recreate it, rerun seed with the wrong environment, or timestamp-shift existing data automatically. Check the migration ledger and back up before future DDL. Run tests on local/test data.

## Apply and review
From the existing repository, save your work and confirm `git status --short` and `git rev-parse HEAD`. Create a release branch, then run `git apply --check path/to/fleettrack.patch` and `git apply path/to/fleettrack.patch`. Do not force the patch against conflicting edits. Review `git diff`. Preserve `.env` outside Git and do not commit credentials; inspect untracked files with `git clean -nd` (preview only). Do not run destructive cleanup.

## Required local test gates
- PHP 8.3+, MySQL/TiDB compatible test DB, Composer, Docker.
- `composer install`; `composer lint`; `composer test`; `composer analyse`; `composer audit`.
- `docker compose config --quiet`; `docker compose build app`; `docker compose up -d`.
- On a fresh **local test** DB only: `docker compose exec app php database/migrate.php` then seed after configuring a unique password.
- Verify /health and /ready, login, dashboards, map, reports, API auth, batch pings, out-of-order pings, idle alert and trip finish, cache hit/miss and Redis failure. Validate data retention separately.
- Run `php bin/deployment-check.php` against the intended environment. It reads the migration ledger and writes only a temporary Redis test key. Exit 1 = DB/config/schema failure; exit 2 = optional Redis failure.
- Confirm timestamp normalization exactly once; keep stored timestamps UTC; inspect suspect historic data instead of globally rewriting it.
- Commit only reviewed tracked changes. Push branch and require a green CI run before merging. Existing CI tests do not cover the full workflow.

## Render service (create or update; no Docker Compose in Render)
- Create Docker Web Service, connect Raghavtripathii/fleettrack, select reviewed branch and Dockerfile at root. Leave Docker Command empty to use image CMD.
- The candidate Apache vhost binds all interfaces on container port 80. Set PORT=80 in Render; do not set 10000 unless Apache config is also changed.
- Same region as the Render Key Value instance; prefer region close to TiDB.
- Configure health check path /ready (DB required). /health is liveness only. Redis failure must not fail readiness.
- Disable auto deploy until smoke testing is done; do not set a migration/seed startup command. Render TLS terminates incoming HTTPS; application production cookies are marked Secure.
- Configure the following variables through Render Environment (do not commit secrets):

| Key | Value |
| --- | --- |
| APP_ENV | production |
| APP_DEBUG | false |
| APP_NAME | FleetTrack |
| APP_URL | actual HTTPS Render URL |
| APP_TIMEZONE | UTC |
| PORT | 80 |
| DB_HOST | exact TiDB public endpoint hostname (no protocol or port) |
| DB_PORT | value in TiDB Connect dialog (commonly 4000) |
| DB_DATABASE | existing database name |
| DB_USERNAME | exact TiDB prefixed username |
| DB_PASSWORD | secret database password |
| DB_TLS_REQUIRED | true |
| DB_SSL_CA | /var/www/html/Cert/isrgrootx1.pem |
| REDIS_URL | actual Render Key Value internal connection URL |
| MAIL_ENABLED | false initially |
| SESSION_NAME | FLEETTRACK_SESSION |
| TRIP_IDLE_TIMEOUT_MINUTES | 5 |
| IDLE_ALERT_MINUTES | 10 |
| OFFLINE_THRESHOLD_MINUTES | 5 |

Add Render service's outbound CIDR ranges to TiDB firewall (Render Connect > Outbound). Do not weaken DB TLS verification. Create Key Value in the same region, leave public access disabled and prefer authenticated internal URL if available. Redis URL supports redis:// and rediss:// (verified TLS), username/password, database 0. Render Free services can sleep or restart and block common SMTP ports. Use free for demo, not guaranteed uninterrupted tracking. For live alerts use a separately scheduled job and an approved mail API/worker.

## Database initialization
If existing TiDB has all 18 migration records, no additional migration required for this patch. Confirm admin user separately; only if it is missing, intentionally seed from local connected environment (also creates demo data) with SEED_ADMIN_PASSWORD >= 12 characters. Never set this credential in source or run seed on each boot. Prefer scoped application DB user, separate migration account and secure secret rotation.

## Live smoke tests
1. Deploy reviewed commit and check logs for successful build and Apache listening on port 80.
2. GET /health => 200; GET /ready => 200. If 503, confirm connection settings, CA file, allowlist and privileges.
3. /login => login works; secure session cookie; /tracking map loads.
4. Use sandbox/demo device to submit authenticated ping with current UTC timestamp, assert 201 and correct coordinates; retry same ping => 200 duplicate.
5. Submit late ping, verify stored history but unchanged live state; verify trip idle/stop, geofence and alert behavior.
6. Repeated live requests within cache TTL => miss then hit (when no new GPS invalidation); cache outage => DB fallback. Use appropriate test environment for outage simulation.
7. Reports and CSV, viewer role restrictions, rotation, logout.
8. Run deployment-check from Render shell if plan supports it; free services do not provide interactive shell, so use HTTP readiness and app smoke tests.
9. Inspect metrics and logs without exposing secrets; if failure, roll back to previous verified commit and preserve DB.

Official reference: https://render.com/docs/web-services | https://render.com/docs/key-value | https://render.com/docs/outbound-ip-addresses | https://render.com/docs/free | https://docs.pingcap.com/tidbcloud/secure-connections-to-serverless-clusters/
