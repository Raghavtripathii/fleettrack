# FleetTrack architecture

## System context

[![FleetTrack cloud architecture](diagrams/cloud-architecture.png)](diagrams/cloud-architecture.png)

The visual deployment overview focuses on the core application and offline scheduler. The logical diagram below additionally includes optional SMTP and third-party map/CDN resources.

```mermaid
flowchart LR
    SIM[Simulated GPS devices] -->|HTTPS JSON / device key| APP[PHP / Apache application]
    USER[Browser: admin, manager, viewer] -->|HTTPS / session + CSRF| APP
    APP -->|PDO, verified TLS in cloud| DB[(MySQL / TiDB)]
    APP <-->|Optional live cache| REDIS[(Redis)]
    WORKER[Cloudflare scheduled Worker] -->|Restricted account / TiDB HTTPS driver| DB
    BACKUP[Manual GitHub workflow] -->|Authenticated job endpoint| APP
    APP -.->|Optional SMTP| MAIL[Mail service]
    USER -.->|Map tiles and chart resources| EXT[External providers]
```

Render hosts the Dockerized PHP application. TiDB is the cloud database and the source of truth. The Cloudflare Worker runs independently of the web app. The manual GitHub job is a fallback, not a second enabled automatic scheduler.

## Application layers

[![FleetTrack application component diagram](diagrams/application-components.png)](diagrams/application-components.png)


| Location | Responsibility |
| --- | --- |
| `public/index.php`, `config/routes.php` | Bootstrap, error handling and route dispatch |
| `app/Core/` | Configuration, database, sessions, request/response, authorization, rate limiting, Redis |
| `app/Controllers/`, `app/Middleware/` | Page/API request orchestration and access checks |
| `app/Models/`, `app/Services/` | Storage, telemetry, trips, geofences, alerting, audit and mail |
| `app/Views/`, `public/assets/` | Responsive views, fleet polling, Leaflet maps and playback |
| `database/migrations/` | 18 ordered migrations; schema and indexes |
| `scheduler/cloudflare/` | Independent offline status and alert worker |
| `tests/Unit/`, `tests/Frontend/`, `tests/Integration/` | Unit, frontend behavior and isolated HTTP/database tests |

## Telemetry lifecycle

[![Single GPS ping sequence diagram](diagrams/gps-sequence.png)](diagrams/gps-sequence.png)


1. A device sends single or batch GPS readings to the versioned API, authenticated by a secret key bound to its registered IMEI and active vehicle.
2. The service validates data and time formats, normalizes timestamps to UTC, deduplicates by device and recorded time, and stores accepted history.
3. Out-of-order readings remain history and must not regress the latest vehicle state. Current data drives trip tracking, geofence and alert logic.
4. A browser session requests fleet data through the authenticated live endpoint. Redis may serve a cached result for up to two seconds; the database remains authoritative if Redis is unavailable.
5. The independent five-minute offline job rechecks stale vehicle state under transaction locks and records the offline transition and alert together. A future valid ping can recover the state. The Worker handles at most five candidates per invocation: an extensive outage can create a backlog.

## Storage and access

[![FleetTrack database relationships](diagrams/database-er.png)](diagrams/database-er.png)

The ER diagram shows selected fields, the declared foreign keys, and relationship cardinalities; the SQL migrations remain authoritative. See the [diagram gallery](diagrams/README.md) for notation, the source files, and the original generated GitDiagram reference.


- Users, drivers, vehicles and GPS devices represent fleet identities and assignment.
- Pings are time-series history; vehicle_state is the latest position and operating status.
- Trips summarize journeys; geofences and assignments define monitored zones.
- Alerts, audit logs and login/device request records support operations and abuse controls.
- Admin, manager and viewer are roles in **one shared fleet**, not different tenants. Browser roles and device credentials are separate mechanisms. See [security guide](SECURITY.md).

The UI may show an offline status based on the last ping and threshold before the scheduler persists the associated alert. Five-minute scheduler frequency does not guarantee an alert exactly five minutes after a ping. The threshold and processing backlog both matter.

## Operational boundaries

Scopes intentionally not claimed: physical GPS device protocols, horizontal session scaling, formal fleet isolation, high-throughput load testing, backup restore verification and guaranteed availability. Redis caches data, not authentication or authorization. Browser polling is not a push/WebSocket connection. Test and production environments must never share data or secrets.
