# FleetTrack Performance Guide

## 1. Existing GPS History Indexes

Migration 005 creates:

- uq_pings_device_recorded: UNIQUE(device_id, recorded_at)
- idx_pings_vehicle_recorded: INDEX(vehicle_id, recorded_at)

These indexes support device deduplication, vehicle history retrieval and
time-range queries. Do not add duplicate indexes without measuring the query plan.

## 2. EXPLAIN Baseline

Run the following against the FleetTrack MySQL database:

```sql
EXPLAIN
SELECT id, lat, lng, speed_kmh, heading, ignition, recorded_at
FROM pings
WHERE vehicle_id = 1
  AND recorded_at >= NOW() - INTERVAL 1 DAY
ORDER BY recorded_at DESC
LIMIT 1000;
```

The vehicle/time composite index should be considered by the optimizer.

For device history:

```sql
EXPLAIN
SELECT id, recorded_at, lat, lng
FROM pings
WHERE device_id = 1
  AND recorded_at >= NOW() - INTERVAL 1 DAY
ORDER BY recorded_at DESC
LIMIT 1000;
```

The unique device/time index supports this lookup.

For production investigation, use:

```sql
EXPLAIN ANALYZE
SELECT id, lat, lng, recorded_at
FROM pings
WHERE vehicle_id = 1
  AND recorded_at >= NOW() - INTERVAL 1 DAY
ORDER BY recorded_at DESC
LIMIT 1000;
```

EXPLAIN ANALYZE executes the query. Use carefully on large datasets.

## 3. Before/After Measurement

Record these metrics before changing indexes:

- Query duration
- Rows examined
- Rows returned
- Chosen key
- Estimated rows
- Sort or temporary-table operations

After a schema change, rerun the identical query with identical data volume.
Compare the plan and execution time. Do not claim a performance improvement
without measured results.

No new composite ping index is proposed in this phase because existing
indexes already cover the main device/time and vehicle/time access patterns.

## 4. GPS Data Retention

GPS history grows continuously.

Recommended operational policy:

- Keep recent operational history online according to business requirements.
- Archive older history before deleting it.
- Define a retention period with the organization and applicable legal obligations.
- Run retention jobs in controlled batches.
- Monitor database size, backup size and purge duration.
- Never delete data solely because it is old without an approved policy.

Example purge preview:

```sql
SELECT COUNT(*)
FROM pings
WHERE recorded_at < NOW() - INTERVAL 365 DAY;
```

Only after archive, backup and retention approval, deletion can be performed
in small batches. Do not execute a large production DELETE without a maintenance plan.

## 5. Partitioning Notes

MySQL partitioning may help very large time-series tables, but it adds operational
complexity.

Before partitioning:

- Confirm table size and insert/query workload.
- Review MySQL partitioning restrictions on unique keys and foreign keys.
- Ensure every unique key includes the partitioning column where required.
- Test migrations, backup/restore, retention and query plans on a copy.
- Compare partition pruning and query performance against the current indexes.

Partitioning is not automatically faster for small or medium tables.

## 6. Load Testing

Use bin/loadtest.php only on a test environment.

The script submits batches of GPS pings through the authenticated API.
It records request latency, HTTP failures, aggregate throughput and P95 batch latency.

A successful HTTP response does not guarantee every individual ping was accepted.
Inspect API response bodies and database results when validating application-level
success counts.

Do not run the test against production without explicit approval and a data cleanup plan.
