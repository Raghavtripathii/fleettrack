# FleetTrack security guide

## Scope and access policy

FleetTrack currently manages one shared fleet, not independent tenant accounts.
All signed-in roles can read fleet records, maps, trips, alerts and reports.
The administrator-only audit log is not included in viewer/manager reports.

| Operation | Admin | Manager | Viewer |
| --- | --- | --- | --- |
| Read shared fleet and reports | Yes | Yes | Yes |
| Create/edit vehicles, drivers, devices and geofences | Yes | Yes | No |
| Acknowledge alerts | Yes | Yes | No |
| Create users or view audit logs | Yes | No | No |
| Submit GPS readings | Dedicated active device key, not a browser session | | |

The viewer restriction on acknowledgement is deliberate: viewers are read-only.
Server guards are authoritative; hiding UI buttons alone is not authorization.
Device keys must match the supplied IMEI and an active assigned vehicle.

## Session and authentication

- Login regenerates the session ID and discards the pre-login CSRF token.
- Authenticated sessions expire after 30 minutes without authenticated HTTP
  activity, or after eight hours regardless of activity. A visible dashboard
  polling the live API counts as activity; hidden-tab polling is paused.
  Sessions created before the upgrade require signing in again.
- Production cookies are Secure, HttpOnly and SameSite=Lax. Login and all
  authenticated browser mutations require a session-bound CSRF token.
- Login failures are counted per email/IP (five) and per normalized account
  (ten across IPs) over a ten-minute window. The account lock can also affect
  legitimate users; use application monitoring and edge rate controls for a
  public fleet. Existing SQL count/insert throttles are not atomic distributed
  rate limiters under concurrent requests. No frontend IP forwarding headers
  are trusted; the existing observed connection IP may refer to a proxy.
- New bcrypt passwords require at least 12 characters and at most 72 bytes.
  Existing valid credentials remain compatible. MFA is not implemented.
- Session authorization is based on the authenticated role stored at login;
  changes to a user made directly in the database do not revoke every active
  session immediately. The current application exposes no role-edit feature.

## HTTP and data controls

- Dynamic responses (including CSV and one-time device keys) are marked
  private/no-store. Production responses add one-year HSTS; deploy only
  behind HTTPS as before.
- Apache disables directory listing and applies CSP, framing/MIME, referrer
  and permissions policies. The existing CSP still permits inline scripts and
  styles and approved external map/chart/CDN resources; it is defense-in-depth,
  not complete XSS prevention. The PHP development server does not use .htaccess.
- Malformed JSON or JSON arrays at the root return 400; bodies above 1 MiB
  are rejected with 413. Batch size remains 1–100, not a guarantee against
  resource exhaustion. Valid ping timestamp strings use ISO-8601 or the
  legacy plain YYYY-MM-DD HH:MM:SS (UTC); malformed dates and types are rejected.
- GPS keys are random lowercase hex secrets, stored as hashes. Prefix plus
  digest lookup handles prefix collisions; inactive/unassigned devices and
  inactive vehicles cannot authenticate. Rotating a key invalidates future
  use of the old key; already-started requests may finish.
- PDO prepared statements and HTML escaping remain in place. CSV fields
  with formula-like text are prefixed and serialized using CSV escaping.
  This reduces formula interpretation risk; spreadsheet save/reopen behavior
  may undo escaping. Treat exports as untrusted, and import data as text
  where appropriate. Numeric coordinates are preserved.
- Production exception responses and exception logs omit stack traces and
  raw database/error messages; a reference is logged for investigation.
  Explicit local HTML debug mode can still reveal exception text.
- Verified TLS remains required for the production TiDB connection. Redis
  remains an optional live-data cache, not an authority or authorization layer.

## Isolated automated checks

Run the following from PowerShell with local Docker Desktop running:

    powershell.exe -NoProfile -ExecutionPolicy Bypass -File tests/Integration/Run-SecurityE2E.ps1

The launcher creates one new Compose project with a random identifier,
a new MySQL test database/volume, Redis, and a loopback-only HTTP port.
It builds from the repository, applies all migrations to that *new* database,
seeds synthetic test identities, runs the HTTP assertions, checks database
persistence and audit records, and tests Redis fallback. It then removes
only its test project/resources. It does not read production .env or use
the existing app/database containers. Do not run the seed or HTTP driver
by themselves against a different environment.

Also run Composer lint, PHPUnit, PHPStan, and Composer audit (network access
required for advisories). An unavailable vulnerability database or failing
audit is not a passing result. Review advisories before production release.

## Operational checks before release

- Verify HTTPS and HSTS on your actual Render deployment.
- Verify database TLS, provider backups, and restoration independently.
- Rotate any exposed scheduler/device credentials and store them only in
  authorized secret settings. Do not print them in terminal output.
- Review provider logs for unusual traffic; define retention for audit,
  login-attempt and GPS records.
- Preserve a rollback release, review dependency advisories, and avoid
  stress or destructive tests on the hosted deployment.
- Single-fleet scope is intentional. Do not claim tenant isolation, actual
  GPS hardware validation, or formal security certification.
- For a larger fleet, prioritize MFA, session revocation on role changes,
  stronger edge abuse controls, CSP nonces/hashes and external assessment.

## Reference guidance

- OWASP Session Management Cheat Sheet:
  https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html
- OWASP Authentication Cheat Sheet:
  https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html
- OWASP CSV Injection:
  https://owasp.org/www-community/attacks/CSV_Injection

Report security problems privately to the maintainer; do not publish real
credentials or fleet location data in issue reports.
