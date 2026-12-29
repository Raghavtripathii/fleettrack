
# FleetTrack

FleetTrack is a PHP and MySQL fleet tracking backend and dashboard.

It is tested using simulated GPS devices and is designed to demonstrate
vehicle tracking, GPS ingestion, device authentication, and fleet management.

## Tech Stack

- PHP 8.3
- MySQL 8
- PDO
- Composer
- PSR-4 Autoloading
- MVC Architecture
- Bootstrap 5
- Leaflet
- JavaScript

## Requirements

- PHP 8.3+
- Composer
- MySQL 8 or MariaDB
- Apache or PHP development server

## Setup

Clone the repository:

```bash
git clone https://github.com/Raghavtripathii/fleettrack.git
cd fleettrack
```

Install dependencies:

```bash
composer install
```

Copy `.env.example` to `.env`. Set a unique seed admin password (at least 12 characters) if creating demo data. For TiDB or any production database, configure verified TLS. See [Render deployment runbook](docs/RENDER_DEPLOYMENT.md).

Create the database:

```sql
CREATE DATABASE fleettrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Run migrations:

```bash
php database/migrate.php
```

Seed demo data:

```bash
php database/seeds/seed.php
```

Run the application:

```bash
php -S 127.0.0.1:8080 -t public
```

Open:

http://127.0.0.1:8080

## Current Status

Phase 10 - Fleet tracking, trips, alerts, reports and Redis cache

- Composer and PSR-4
- MVC routing
- Request and Response
- PDO database connection
- Migration runner
- Database schema
- Demo data seeder

## Project Scope

This project uses simulated GPS data.

It does not claim to use real GPS tracking hardware.

## License

MIT

## Phase 10 — Redis live fleet cache

The `/api/v1/fleet/live` response is cached in Redis for 2 seconds. A newly
stored GPS ping invalidates the cache. Redis is an optimization only: connection
or command failures are treated as cache misses, so MySQL remains the source of
truth and ping ingestion is not rejected when Redis is unavailable.

Docker Compose starts a Redis 7 Alpine service automatically. Redis is internal
to the Compose network and is not published to the host. The cache currently
uses one fleet-wide key; if tenant isolation is added later, cache keys must
include the tenant identity before enabling tenant-specific data.

To apply after pulling the updated source, rebuild the app and start Redis:

```powershell
docker compose up -d --build
docker compose ps
```

Check the live endpoint after logging in; JSON includes `cache: "hit"` or
`cache: "miss"` for operational visibility. Do not use the cache marker as a
security or authorization signal.
