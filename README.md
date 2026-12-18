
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

- PHP 8.2+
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

Copy `.env.example` to `.env`.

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

Phase 0 - Foundation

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
