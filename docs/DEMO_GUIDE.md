# Local demonstration and acceptance walkthrough

Use a fresh disposable local fleet or the existing designated test vehicle only with the maintainer's authorization. Do not reproduce test actions on real vehicles, publish coordinates/keys, or seed the cloud database. See [README](../README.md) for fresh local setup.

## Demonstration sequence

| Step | Show | Expected result |
| --- | --- | --- |
| 1 | Sign in as administrator, toggle dark/light mode, shrink to mobile | Theme persists; navigation and layout work |
| 2 | Open Vehicles, Drivers and GPS devices | Test records load; register and assign a test device |
| 3 | Open Live tracking, use filters and refresh | Latest test vehicle, status and last GPS time appear |
| 4 | Review Trip history and play a recorded route | Map, playback controls and trip metrics display |
| 5 | Review circular Geofences and Alerts | Test geofence/overspeed/idle/offline events visible; manager can acknowledge |
| 6 | Open Reports | Date filters, trip metrics and CSV downloads work; admin sees audit log |
| 7 | Sign in as a viewer in a separate browser profile | Read-only views work, management and acknowledgement are forbidden |
| 8 | Sign out | Session-protected pages/API no longer accessible |

The UI uses recorded data, so graphs and alerts depend on the test fixture. A device can be active but its telemetry state can be offline. The status filter on a loaded table applies only to the loaded rows where indicated by the UI.

## Simulated GPS

The fastest repeatable functional demonstration is the disposable integration runner:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File tests/Integration/Run-SecurityE2E.ps1
```

It generates synthetic keys and test identities, exercises GPS ingestion, duplicate and delayed data, trips, geofences, alerts and recovery, verifies the resulting database, stops test Redis to check fallback, and removes only its unique test project. This data is not retained for the interactive demo.

For an interactive demonstration, use an already assigned local demo device and its own API key. `POST /api/v1/ping` uses the fields and key header documented in [OpenAPI](openapi.yaml). The existing `bin/simulator.php` is an optional continuous local simulator requiring exactly five registered devices, their keys, PHP cURL, and an explicit local `SIMULATOR_URL`. Configure these only in an ignored local environment, never publish them, and stop the simulator with Ctrl+C. Single/batch API callers need not use that simulator.

## Production acceptance

After deployment, perform read-only browsing on the hosted service with authorized existing accounts. Use [release checklist](RELEASE_CHECKLIST.md) for the separate live HTTP and scheduler checks. Any production vehicle status change, alert acknowledgement or key rotation requires an explicit designated test-record plan. Actual SMTP delivery, backup restoration and hardware integration are separate acceptance activities.
