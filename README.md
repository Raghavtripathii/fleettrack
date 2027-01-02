# FleetTrack

FleetTrack is a cloud-hosted fleet management and GPS tracking application built with PHP, MySQL-compatible storage and vanilla JavaScript. It turns simulated GPS telemetry into vehicle positions, trips, alerts and operational reports.

**Live application:** [FleetTrack on Render](https://fleettrack-31l7.onrender.com/) (sign-in required; the free demonstration service may take time to wake).

**Release:** [v1.1.0](https://github.com/Raghavtripathii/fleettrack/releases/tag/v1.1.0) · [Changelog](CHANGELOG.md) · [Demo guide](docs/DEMO_GUIDE.md)

The project is a functional, single-fleet MVP developed and tested with simulated devices, not a certified commercial tracking system or a validated hardware integration.

## Application preview

[![FleetTrack dark-theme sign-in screen](docs/screenshots/login-dark.webp)](https://fleettrack-31l7.onrender.com/login)

*Actual FleetTrack sign-in interface. Click to open the hosted app; no login credentials are included.*

## Features

- Responsive overview, light/dark themes, fleet status and live vehicle map.
- Vehicle, driver and GPS device management; hashed device API keys and key rotation.
- Authenticated single/batch GPS ingestion, duplicate handling and historical points.
- Trip history and route playback; circular geofences; overspeed, idle, geofence and offline alerts.
- Alert acknowledgement, reporting, CSV exports and administrator audit logs.
- Admin, manager and viewer roles; session expiry, CSRF protection and login throttling.
- Optional Redis live-fleet caching, database fallback and an independent Cloudflare offline scheduler.

## Architecture and stack

PHP 8.3 / Apache · PDO · MySQL 8.4 or TiDB Cloud · Redis · Leaflet · Chart.js · HTML/CSS/JavaScript · Composer · Docker · GitHub Actions · Render · Cloudflare Workers.

[![FleetTrack cloud system architecture](docs/diagrams/cloud-architecture.png)](docs/diagrams/cloud-architecture.png)

Render runs the Dockerized web application, TiDB Cloud stores fleet records, and an independent Cloudflare Worker checks for stale vehicle state every five minutes. Redis is an optional live-fleet cache. GitHub Actions validates changes, while Render deploys from the repository's main branch.

The browser dashboard uses HTTP polling rather than WebSockets. Offline detection can continue while the Render web service is asleep, provided the Worker and TiDB are available.

### Architecture diagrams

| Diagram | What it explains |
| --- | --- |
| [Cloud architecture](docs/diagrams/cloud-architecture.png) | Deployment, data stores, CI and independent scheduler |
| [Application components](docs/diagrams/application-components.png) | PHP MVC, authenticated APIs, services and supporting components |
| [Database relationships (ER diagram)](docs/diagrams/database-er.png) | All 15 tables, keys and relationships across 18 migrations |
| [GPS ingestion sequence](docs/diagrams/gps-sequence.png) | Request authentication, validation, transaction and response |
| [Original GitDiagram reference](docs/diagrams/gitdiagram-reference.webp) | User-supplied generated code overview; not the authoritative cloud architecture |

See [architecture and data flow](docs/ARCHITECTURE.md) for component responsibilities and limitations, or the [diagram gallery](docs/diagrams/README.md) for the full-size images, notation and editable sources.

## Local development (fresh test environment)

Prerequisites: Git, Docker Desktop with Linux containers, Docker Compose, PHP 8.3+, Composer and Node.js 20+ for the verification tools.

Use a **fresh local clone and disposable demo data**. Do not replace a working production-connected `.env`, connect the test services to TiDB, or run the seeder against a live fleet.

```powershell
git clone https://github.com/Raghavtripathii/fleettrack.git fleettrack-demo
cd fleettrack-demo
Copy-Item .env.example .env
```

In the new local `.env`, choose unique database passwords and a unique `SEED_ADMIN_PASSWORD` (at least 12 characters, at most 72 bcrypt bytes). Keep `APP_ENV=local`, `APP_DEBUG=false`, `MAIL_ENABLED=false`, and local database names. The normal development Compose file publishes app, MySQL and Mailpit ports: use it only on a trusted local machine/network; ensure those host ports are available and not publicly exposed. The isolated test runner below publishes only a random loopback app port.

```powershell
composer install
docker compose -p fleettrack-demo up -d --build
docker compose -p fleettrack-demo exec -T app php database/migrate.php
docker compose -p fleettrack-demo exec -T app php database/seeds/seed.php
```

Open [http://localhost:8080/login](http://localhost:8080/login) (adjust for the local APP_PORT). Sign in as `admin@fleettrack.local` using the password you set. The seed is for demo data only; register/assign a GPS device in the UI before sending authenticated simulator data. Stop demo containers with `docker compose -p fleettrack-demo stop`; this preserves the local volume.

See [demo walkthrough](docs/DEMO_GUIDE.md) for safe GPS and role demonstrations.

## Quality checks

Run on your development machine from the repository root:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File bin/Verify-Release.ps1
```

The release verifier checks the locked dependencies, PHP lint, PHPUnit, PHPStan, frontend JavaScript, and the isolated Docker security/functional test suite. It does not run production migrations or use your production credentials. GitHub Actions runs the fast PHP and frontend checks plus dependency audit on pushes and pull requests; the Docker integration test is a separate local release gate.

The Phase 3 verification reported 62 PHPUnit tests / 92 assertions, 99 HTTP assertions, database assertions, Redis outage fallback, and a clean Composer audit after upgrading PHPMailer to 7.5.3. Rerun the checks for each release; this is not a formal security certification.

## Deployment and operations

- [Render + TiDB Cloud runbook](docs/RENDER_DEPLOYMENT.md)
- [Release checklist and rollback](docs/RELEASE_CHECKLIST.md)
- [Cloudflare offline scheduler](scheduler/cloudflare/README.md)
- [Security controls and limitations](docs/SECURITY.md)
- [Performance and retention guidance](docs/PERFORMANCE.md)
- [HTTP API specification](docs/openapi.yaml)
- [Changelog](CHANGELOG.md)

Avoid real credentials, raw device keys, fleet locations or personal data in commits, screenshots and issue reports.

## Scope

The application uses one shared fleet. Hardware protocols, multi-tenant isolation, MFA, guaranteed uptime, production load capacity and backup restoration have not been independently validated. SMTP notification delivery is optional and requires separate testing. Map tiles and chart resources depend on external services. The hosted demo is not a production SLA.

Project metadata declares the MIT license.
