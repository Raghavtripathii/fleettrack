import { connect } from "@tidbcloud/serverless";

const TEST_REG = "FT-TEST-001";
const BATCH = 5;

function assertOne(result) {
  if (Number(result?.rowsAffected) !== 1) {
    throw new Error("Unexpected number of affected rows");
  }
}

async function processVehicle(db, id, mode, minutes) {
  let tx;
  let stage = "begin";

  try {
    tx = await db.begin();

    stage = "transaction mode";

    const settings = await tx.execute(
      "SELECT @@tidb_txn_mode AS mode"
    );

    if (String(settings[0]?.mode).toLowerCase() !== "pessimistic") {
      throw new Error("Pessimistic mode not confirmed");
    }

    stage = "lock vehicle";

    const vehicles = await tx.execute(
      "SELECT reg_no FROM vehicles WHERE id = ? AND is_active = 1 FOR UPDATE NOWAIT",
      [id]
    );

    if (!vehicles.length ||
        (mode === "test" && vehicles[0].reg_no !== TEST_REG)) {
      await tx.rollback();
      tx = null;
      return false;
    }

    stage = "lock and recheck state";

    const states = await tx.execute(
      `SELECT lat, lng, last_ping_at FROM vehicle_state
       WHERE vehicle_id = ? AND status <> 'offline'
       AND last_ping_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL ? MINUTE)
       FOR UPDATE NOWAIT`,
      [id, minutes]
    );

    if (!states.length) {
      await tx.rollback();
      tx = null;
      return false;
    }

    const state = states[0];

    const meta = JSON.stringify({
      last_ping_at: state.last_ping_at,
      threshold_minutes: minutes
    });

    const message =
      `Vehicle ${vehicles[0].reg_no} has been offline for more than ${minutes} minutes.`;

    stage = "update state";

    assertOne(await tx.execute(
      `UPDATE vehicle_state
       SET status = 'offline', speed_kmh = 0 WHERE vehicle_id = ? AND status <> 'offline'`,
      [id],
      { fullResult: true }
    ));

    stage = "insert alert";

    assertOne(await tx.execute(
      `INSERT INTO alerts
       (vehicle_id, type, message, lat, lng, occurred_at, meta)
       VALUES (?, 'offline', ?, ?, ?, UTC_TIMESTAMP(), ?)`,
      [id, message, state.lat, state.lng, meta],
      { fullResult: true }
    ));

    stage = "commit";

    await tx.commit();

    tx = null;

    return true;

  } catch (error) {
    console.error("Failed stage: " + stage);

    for (const field of ["code", "errno", "status"]) {
      const value = String(error?.[field] ?? "");

      if (/^\d{1,6}$/.test(value)) {
        console.error(field + ": " + value);
      }
    }

    if (tx) {
      try {
        await tx.rollback();
      } catch {
        console.error("Rollback not confirmed; check database before retrying");
      }
    }

    throw new Error("Offline transaction failed");
  }
}

export async function runOfflineChecks(db, mode, minutes) {
  if (!["test", "fleet"].includes(mode) ||
      !Number.isInteger(minutes) ||
      minutes < 1 || minutes > 1440) {
    throw new Error("Invalid scheduler configuration");
  }

  const where = mode === "test" ? "AND v.reg_no = ?" : "";

  const params = mode === "test"
    ? [minutes, TEST_REG]
    : [minutes];

  const rows = await db.execute(
    `SELECT vs.vehicle_id
     FROM vehicle_state vs
     JOIN vehicles v ON v.id = vs.vehicle_id
     WHERE v.is_active = 1 AND vs.status <> 'offline'
       AND vs.last_ping_at <
           DATE_SUB(UTC_TIMESTAMP(), INTERVAL ? MINUTE)
       ${where}
     ORDER BY vs.last_ping_at, vs.vehicle_id
     LIMIT ${BATCH}`,
    params
  );

  let count = 0;
  let failures = 0;

  for (const row of rows) {
    try {
      if (await processVehicle(
        db,
        String(row.vehicle_id),
        mode,
        minutes
      )) {
        count++;
      }
    } catch {
      failures++;
    }
  }

  console.log(JSON.stringify({
    mode,
    candidates: rows.length,
    newly_offline: count,
    failures
  }));

  if (failures) {
    throw new Error("One or more vehicle checks failed");
  }

  return count;
}

export default {
  async fetch() {
    return new Response("Not found", { status: 404 });
  },

  async scheduled(controller, env) {
    if (!env.TIDB_PASSWORD) {
      throw new Error("Missing database secret");
    }

    const db = connect({
      host: env.TIDB_HOST,
      username: env.TIDB_USERNAME,
      password: env.TIDB_PASSWORD,
      database: env.TIDB_DATABASE
    });

    await runOfflineChecks(
      db,
      env.SCHEDULER_MODE,
      Number(env.OFFLINE_THRESHOLD_MINUTES)
    );
  }
};