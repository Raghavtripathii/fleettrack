# Changelog

## v1.1.0 — Release candidate

This version is prepared for the next release. The tag and release should be published only after the release checklist is complete.

### Interface and usability
- Unified responsive fleet management workspace, light/dark theme and dashboard.
- Improved tracking map, trip playback, filters, forms, reports and empty/error feedback.
- More efficient polling with request timeout, error backoff and hidden-tab pause; update map markers and lists only when data changes.

### Security and reliability
- Application session idle/absolute limits, login session and CSRF rotation, account throttling and viewer read-only alert actions.
- Stronger GPS device authentication, JSON request limits and telemetry validation.
- No-store responses, safer production errors, security headers and CSV formula-injection mitigation.
- PHPMailer minimum 7.5.3 in the 7.5 patch line; clean locked dependency audit in the verified Phase 3 run.
- Automated unit, frontend and disposable Docker security/functional checks, including Redis outage and offline alert idempotence.

### Release readiness
- Updated architecture, local demo, deployment and release documentation.
- Added reusable local and hosted release verification commands and frontend/Composer audit checks to CI.
- No new database migrations, storage resets, Cloudflare scheduler changes or production environment changes in the redesign/hardening release.
- Existing users must sign in again after the session-policy upgrade.

## v1.0.0 — Functional cloud MVP

- GPS ingestion, fleet dashboard, vehicle/driver/device management, trips, geofences, alerts, reports and audit logs.
- Render/TiDB deployment, optional Redis cache and independently scheduled Cloudflare offline alert engine.
- Simulated GPS integration; not a hardware or commercial service certification.
