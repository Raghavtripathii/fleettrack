# Release checklist — proposed v1.1.0

Do not mark a checkbox complete until its evidence is available. Phase 3 local tests succeeded; Phase 4 and the hosted v1.1.0 deployment are not yet verified.

## Local release gate

- [ ] Work on the verified feature branch with previous phase commits recorded; confirm `git status` and inspect changed files.
- [ ] Run `powershell.exe -NoProfile -ExecutionPolicy Bypass -File bin/Verify-Release.ps1` (local Docker Desktop must be running).
- [ ] Confirm PHP lint, PHPUnit, PHPStan, locked dependency audit and frontend checks; HTTP/DB integration and Redis fallback pass and disposable resources are removed.
- [ ] Confirm PHPMailer is at least 7.5.3 within the selected patch line; no advisory ignored.
- [ ] Check browser on desktop/mobile and both themes, using test data and authorized roles.
- [ ] Confirm no environment secrets, local backup, private telemetry or generated dependencies are tracked. Do not paste secret values into results.
- [ ] Commit reviewed Phase 4 files individually. Verify final working tree is clean.

## GitHub gate

- [ ] Push the feature branch; open its PR against main. Review the file list and separate phase commits.
- [ ] Wait for green FleetTrack Quality checks; resolve any failure. CI includes PHP checks, frontend and dependency audit. The local Docker E2E is separately recorded.
- [ ] Confirm the previous Render revision is known; coordinate auto-deploy as instructed in [deployment runbook](RENDER_DEPLOYMENT.md).
- [ ] Merge using **Create a merge commit** to preserve individual commits. Pull main locally with `git pull --ff-only origin main` and record the full SHA. Require green checks for the merged revision.

## Hosted gate

- [ ] Verify Render deployed that exact SHA; both health/readiness are successful.
- [ ] Run `powershell.exe -NoProfile -ExecutionPolicy Bypass -File bin/Test-HostedRelease.ps1`. Confirm HTTPS, dynamic cache protection, security headers and anonymous fleet API rejection.
- [ ] Authorized browser re-login; check overview, map, trips, geofences, alerts, vehicles, drivers, devices, reports, mobile layout and logout. Check console for unexpected errors.
- [ ] Verify existing TiDB migration ledger, TLS settings and backup policy independently; do not initialize/seed production.
- [ ] Observe at least two successful Cloudflare cron executions in fleet mode. Confirm no failures and no second enabled automatic scheduler. Do not force offline transitions for real vehicles.
- [ ] Record limitations: actual SMTP delivery, physical GPS hardware, production-scale load and backup restoration are not certified by these checks.

## Publish only after the gates pass

If `v1.1.0` is unused locally and remotely, create an annotated tag on the exact verified main commit, push only that tag, then create a GitHub release using the existing tag. See [CHANGELOG](../CHANGELOG.md) for notes. Never move an existing release tag to a different commit.

```powershell
git tag -a v1.1.0 -m "FleetTrack v1.1.0 - UI, security and release readiness"
git push origin v1.1.0
```

Title: **FleetTrack v1.1.0 — Responsive fleet management and security hardening**

Record the tested SHA, UI and security changes, verified checks, simulated-GPS scope and known limitations in release notes. If a check fails, stop publishing and follow the rollback runbook.

## Evidence record (fill in at release time)

| Item | Result |
| --- | --- |
| Reviewed/merged commit | Pending |
| Local verification date/result | Pending |
| GitHub Quality run | Pending |
| Render deployed SHA and smoke result | Pending |
| Cloudflare cron observation | Pending |
| Release tag and publication URL | Pending |

Keep this template free of credentials and actual fleet locations. Evidence may be recorded in the published release notes after verification rather than changing the already-verified SHA.
