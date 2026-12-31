# FleetTrack production operations — Render, TiDB and Cloudflare

This runbook maintains the existing deployment; it does not recreate the application, database or scheduler. The Phase 4 release is pending final local/CI/live checks.

## Existing environments

| Component | Expected configuration |
| --- | --- |
| Web | Existing Docker web service linked to repository main; HTTPS `https://fleettrack-31l7.onrender.com` |
| Database | Existing TiDB Cloud database, verified TLS, 18 migrations already applied |
| Cache | Existing private Render Key Value/Redis endpoint; database fallback |
| Offline scheduler | Existing `fleettrack-offline-scheduler` Cloudflare Worker; five-minute cron; fleet mode |
| Backup | Existing manual GitHub workflow; scheduled mode disabled while the independent Worker is active |

Do not paste passwords, secret URLs or device keys into shared logs. Preserve existing Render environment values, TiDB accounts, TLS CA, Cloudflare secrets, cron and stored data. Do not run seed, test data generation or migration commands against a live environment as part of this release. No new SQL migration is included.

## Confirm existing settings (inspect, do not overwrite)

| Key | Expected value/purpose |
| --- | --- |
| APP_ENV | production |
| APP_DEBUG | false |
| APP_URL | Actual HTTPS URL |
| APP_TIMEZONE | UTC |
| PORT | 80 (Apache vhost) |
| DB_HOST / DB_PORT | Existing TiDB public endpoint and connection port |
| DB_DATABASE / DB_USERNAME | Existing database and scoped account |
| DB_PASSWORD | Existing secret |
| DB_TLS_REQUIRED | true |
| DB_SSL_CA | /var/www/html/Cert/isrgrootx1.pem |
| REDIS_URL | Existing internal connection URL; private, authenticated if configured |
| MAIL_ENABLED | false unless separately tested and authorized |
| SESSION_NAME | Existing session cookie name |
| TRIP_IDLE_TIMEOUT_MINUTES | Existing value (default 5) |
| IDLE_ALERT_MINUTES | Existing value (default 10) |
| OFFLINE_THRESHOLD_MINUTES | 5; synchronize with Worker |
| OFFLINE_JOB_TOKEN | Existing secret for authenticated backup job |

Readiness endpoint is `/ready` and requires DB connectivity; `/health` is liveness, not schema readiness. Redis is optional. Confirm the actual database migration ledger and backup/restoration policy independently. If the plan provides an authorized shell, `php bin/deployment-check.php` checks migration records and an isolated temporary Redis key; otherwise use provider console and HTTP readiness. Do not interpret HTTP 200 alone as verification of all 18 migrations.

## Deploy the reviewed release

1. Complete [local and CI release gates](RELEASE_CHECKLIST.md).
2. Before merging, record the last successful Render deploy ID/commit for rollback. Disable automatic deployment temporarily if a controlled release is desired, preserving the original setting.
3. Merge the reviewed PR into main using a merge commit (do not squash separate file commits). Confirm green quality checks for the merged revision.
4. From the existing Render service, choose Manual Deploy > Deploy a specific commit and select the reviewed main SHA, or verify that an auto-deploy already deployed that exact SHA. Do not deploy a different branch or stale revision. Do not change Docker build/start commands or provision new services.
5. Wait for successful build and health/readiness checks. Re-login after the session-policy upgrade. If the site is sleeping, a first request may take longer than normal.
6. Run the read-only hosted verification command from the repository:

   ```powershell
   powershell.exe -NoProfile -ExecutionPolicy Bypass -File bin/Test-HostedRelease.ps1
   ```

   It requests health, readiness, login and the unauthenticated live endpoint via HTTPS. It never sends credentials or writes data. Headers are checked; it does **not** establish which Git SHA Render deployed. Verify the SHA in Render, then complete the authorized browser checks.
7. Observe the actual Cloudflare scheduler logs for two consecutive invocations: check cron, fleet mode, no errors and `failures: 0`. Do not redeploy the Worker solely for the web release. Keep `OFFLINE_JOB_ENABLED=false` in GitHub repository variables so there is one primary automatic scheduler; preserve the authorized manual backup workflow.
8. Restore the intended auto-deploy setting after the maintenance window and record the outcome. Publish the GitHub release only after these checks succeed.

## Incident and rollback

If readiness, authentication or business functionality fails, stop release promotion and review provider logs without disclosing secrets. Use Render's rollback control or deploy the previous verified commit, then repeat the read-only checks. Do not drop/reseed TiDB, revert data timestamps or rotate all credentials merely to recover a web deployment. Rolling back app code does not roll back DB state or the independent scheduler. If the previous version contains a known dependency advisory, keep the rollback temporary and prioritize a corrected release.

Inspect the Worker separately if offline processing fails; monitor candidates/backlog and failures rather than repeatedly triggering backup jobs. Preserve the dedicated restricted scheduler database account. Use free tiers for demonstration and do not assume uninterrupted service or unlimited capacity.

Official references: [Render deploys](https://render.com/docs/deploys), [Render health checks](https://render.com/docs/health-checks), [Render rollback](https://render.com/docs/rollbacks), [TiDB TLS](https://docs.pingcap.com/tidbcloud/secure-connections-to-serverless-clusters/), [Cloudflare cron](https://developers.cloudflare.com/workers/configuration/cron-triggers/).
