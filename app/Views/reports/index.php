<?php
declare(strict_types=1);
use App\Core\View;
$labels = array_map(static fn($r) => $r['report_day'], $chartRows);
$distances = array_map(static fn($r) => (float)$r['distance_km'], $chartRows);
$tripCounts = array_map(static fn($r) => (int)$r['trips_count'], $chartRows);
?>
<div style="display:flex;justify-content:space-between;gap:15px;flex-wrap:wrap;align-items:center">
  <div><h1>Reports & Analytics</h1><p>Fleet performance, trip activity and audit history.</p></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <a href="/reports/export/trips?from=<?= View::e($from) ?>&to=<?= View::e($to) ?>">Export trips CSV</a>
    <a href="/reports/export/alerts?from=<?= View::e($from) ?>&to=<?= View::e($to) ?>">Export alerts CSV</a>
  </div>
</div>

<form method="get" action="/reports" style="display:flex;gap:12px;align-items:end;flex-wrap:wrap">
  <label>From <input type="date" name="from" value="<?= View::e($from) ?>" required></label>
  <label>To <input type="date" name="to" value="<?= View::e($to) ?>" required></label>
  <button type="submit">Apply dates</button>
</form>

<section style="margin:25px 0;padding:15px;border:1px solid #dbe2ea;border-radius:10px">
  <h2>Daily distance & trips</h2>
  <canvas id="dailyChart" height="100"></canvas>
</section>

<h2>Distance per vehicle per day</h2>
<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse">
<thead><tr><th>Day</th><th>Vehicle</th><th>Trips</th><th>Distance (km)</th></tr></thead><tbody>
<?php if (!$daily): ?><tr><td colspan="4">No trip data for this date range.</td></tr><?php endif; ?>
<?php foreach ($daily as $r): ?><tr style="border-top:1px solid #ddd">
<td><?= View::e($r['report_day']) ?></td><td><?= View::e($r['reg_no']) ?></td>
<td><?= (int)$r['trips_count'] ?></td><td><?= number_format((float)$r['distance_km'],2) ?></td>
</tr><?php endforeach; ?>
</tbody></table></div>

<h2>Moving vs idle utilization</h2>
<p>Moving/idle totals are based on recorded trip duration and each trip's stored idle seconds. Open trips use current UTC time.</p>
<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse">
<thead><tr><th>Vehicle</th><th>Trips</th><th>Moving</th><th>Idle</th><th>Moving %</th><th>Distance km</th></tr></thead><tbody>
<?php foreach ($utilization as $r):
$total = (int)$r['moving_seconds'] + (int)$r['idle_seconds'];
$pct = $total > 0 ? ((int)$r['moving_seconds'] / $total) * 100 : 0;
?>
<tr style="border-top:1px solid #ddd"><td><?= View::e($r['reg_no']) ?></td>
<td><?= (int)$r['trips_count'] ?></td><td><?= gmdate('H:i:s',(int)$r['moving_seconds']) ?></td>
<td><?= gmdate('H:i:s',(int)$r['idle_seconds']) ?></td><td><?= number_format($pct,1) ?>%</td>
<td><?= number_format((float)$r['distance_km'],2) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>

<h2>Top overspeeders</h2>
<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse">
<thead><tr><th>Vehicle</th><th>Name</th><th>Overspeed alerts</th><th>Last event</th></tr></thead><tbody>
<?php if (!$overspeeders): ?><tr><td colspan="4">No overspeed alerts in this date range.</td></tr><?php endif; ?>
<?php foreach ($overspeeders as $r): ?><tr style="border-top:1px solid #ddd">
<td><?= View::e($r['reg_no']) ?></td><td><?= View::e($r['name']) ?></td>
<td><?= (int)$r['overspeed_count'] ?></td><td><?= View::e($r['last_overspeed']) ?></td>
</tr><?php endforeach; ?>
</tbody></table></div>

<?php if ($showAudit): ?>
<h2>Audit log viewer</h2>
<p>Administrative activity (UTC). IP is the observed connection address.</p>
<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse">
<thead><tr><th>Time</th><th>User</th><th>Action</th><th>Entity</th><th>Entity ID</th><th>IP</th><th>Metadata</th></tr></thead><tbody>
<?php if (!$auditLogs): ?><tr><td colspan="7">No audit entries in this date range.</td></tr><?php endif; ?>
<?php foreach ($auditLogs as $r): ?><tr style="border-top:1px solid #ddd">
<td><?= View::e($r['created_at']) ?></td><td><?= View::e($r['user_name'] ?? 'System/Deleted user') ?></td>
<td><?= View::e($r['action']) ?></td><td><?= View::e($r['entity']) ?></td>
<td><?= View::e($r['entity_id'] ?? '') ?></td><td><?= View::e($r['ip'] ?? '') ?></td>
<td><code><?= View::e($r['meta'] ?? '') ?></code></td>
</tr><?php endforeach; ?>
</tbody></table></div>
<p>Page <?= (int)$auditPage ?> of <?= (int)$auditPages ?> |
<?php if ($auditPage > 1): ?><a href="/reports?from=<?= View::e($from) ?>&to=<?= View::e($to) ?>&audit_page=<?= $auditPage-1 ?>">Previous</a><?php endif; ?>
<?php if ($auditPage < $auditPages): ?><a href="/reports?from=<?= View::e($from) ?>&to=<?= View::e($to) ?>&audit_page=<?= $auditPage+1 ?>">Next</a><?php endif; ?>
</p>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.9/dist/chart.umd.min.js"></script>
<script>
const reportLabels = <?= json_encode($labels, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;
const reportDistances = <?= json_encode($distances) ?>;
const reportTrips = <?= json_encode($tripCounts) ?>;
new Chart(document.getElementById('dailyChart'), {
  type: 'bar',
  data: {
    labels: reportLabels,
    datasets: [
      { label: 'Distance (km)', data: reportDistances, yAxisID: 'y' },
      { label: 'Trips', data: reportTrips, type: 'line', yAxisID: 'y1' }
    ]
  },
  options: {
    responsive: true,
    interaction: { mode: 'index', intersect: false },
    scales: {
      y: { beginAtZero: true, title: { display: true, text: 'Distance (km)' } },
      y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'Trips' } }
    }
  }
});
</script>
