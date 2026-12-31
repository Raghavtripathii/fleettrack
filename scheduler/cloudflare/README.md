# FleetTrack Cloudflare Offline Scheduler

Independent scheduled offline detection using Cloudflare Workers
and the TiDB Cloud serverless JavaScript driver.

## Deployment

1. Run `npm ci`.
2. Copy `wrangler.jsonc.example` to `wrangler.jsonc`.
3. Configure the TiDB hostname and restricted scheduler username.
4. Authenticate using `npx wrangler login`.
5. Configure TIDB_PASSWORD using `npx wrangler secret put TIDB_PASSWORD`.
6. Validate using `npx wrangler deploy --dry-run`.
7. Deploy using `npx wrangler deploy`.
8. Monitor using `npx wrangler tail`.

## Operation

- Runs every five minutes.
- Uses pessimistic database transactions.
- Updates stale vehicle state and inserts the corresponding alert atomically.
- Rechecks vehicle state to prevent duplicate offline alerts.
- Starts in test mode for FT-TEST-001.
- Switch SCHEDULER_MODE to fleet after verification.
- Processes a maximum of five candidates per invocation.
- Keep the offline threshold synchronized with the PHP application.
- Disable scheduled GitHub offline checks by setting OFFLINE_JOB_ENABLED=false.
- Preserve the existing manual GitHub workflow as a backup.

## Security and limitations

Use a dedicated restricted database account.
Never commit database credentials or local configuration.
The TiDB HTTP driver transaction API is experimental.
Free-tier service quotas apply and availability is not guaranteed.