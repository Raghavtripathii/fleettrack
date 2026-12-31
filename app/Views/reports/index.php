<?php
declare(strict_types=1);
use App\Core\View;
$labels = array_map(static fn($r) => $r['report_day'], $chartRows);
$distances = array_map(static fn($r) => (float)$r['distance_km'], $chartRows);
$tripCounts = array_map(static fn($r) => (int)$r['trips_count'], $chartRows);
?>
<div class="page-heading">
  <div><h1>Reports & Analytics</h1><p>Fleet performance, trip activity and audit history.</p></div>
  <div class="heading-actions">
    <a class="button button-secondary" href="/reports/export/trips?from=<?= View::e($from) ?>&to=<?= View::e($to) ?>">Export trips CSV</a>
    <a class="button button-secondary" href="/reports/export/alerts?from=<?= View::e($from) ?>&to=<?= View::e($to) ?>">Export alerts CSV</a>
  </div>
</div>

<form method="get" action="/reports" class="filter-bar">
  <label>From <input type="date" name="from" value="<?= View::e($from) ?>" required></label>
  <label>To <input type="date" name="to" value="<?= View::e($to) ?>" required></label>
  <button type="submit">Apply dates</button>
</form>

<section class="panel">
  <h2>Daily distance & trips</h2>
  <div class="chart-container"><canvas id="dailyChart" role="img" aria-label="Daily distance and trip counts"></canvas></div><p id="report-chart-feedback" role="status" class="muted" hidden>Chart unavailable. The underlying report tables are still available below.</p>
</section>

<h2 class="section-title">Distance per vehicle per day</h2>
<div class="table-wrap"><table>
<thead><tr><th>Day</th><th>Vehicle</th><th>Trips</th><th>Distance (km)</th></tr></thead><tbody>
<?php if (!$daily): ?><tr><td colspan="4">No trip data for this date range.</td></tr><?php endif; ?>
<?php foreach ($daily as $r): ?><tr>
<td><?= View::e($r['report_day']) ?></td><td><?= View::e($r['reg_no']) ?></td>
<td><?= (int)$r['trips_count'] ?></td><td><?= number_format((float)$r['distance_km'],2) ?></td>
</tr><?php endforeach; ?>
</tbody></table></div>

<h2 class="section-title">Moving vs idle utilization</h2>
<p>Moving/idle totals are based on recorded trip duration and each trip's stored idle seconds. Open trips use current UTC time.</p>
<div class="table-wrap"><table>
<thead><tr><th>Vehicle</th><th>Trips</th><th>Moving</th><th>Idle</th><th>Moving %</th><th>Distance km</th></tr></thead><tbody>
<?php if (!$utilization): ?><tr><td colspan="6" class="empty-cell">No utilization data for this date range.</td></tr><?php endif; ?>
<?php foreach ($utilization as $r):
$total = (int)$r['moving_seconds'] + (int)$r['idle_seconds'];
$pct = $total > 0 ? ((int)$r['moving_seconds'] / $total) * 100 : 0;
?>
<tr><td><?= View::e($r['reg_no']) ?></td>
<td><?= (int)$r['trips_count'] ?></td><td><?= gmdate('H:i:s',(int)$r['moving_seconds']) ?></td>
<td><?= gmdate('H:i:s',(int)$r['idle_seconds']) ?></td><td><?= number_format($pct,1) ?>%</td>
<td><?= number_format((float)$r['distance_km'],2) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>

<h2 class="section-title">Top overspeeders</h2>
<div class="table-wrap"><table>
<thead><tr><th>Vehicle</th><th>Name</th><th>Overspeed alerts</th><th>Last event</th></tr></thead><tbody>
<?php if (!$overspeeders): ?><tr><td colspan="4">No overspeed alerts in this date range.</td></tr><?php endif; ?>
<?php foreach ($overspeeders as $r): ?><tr>
<td><?= View::e($r['reg_no']) ?></td><td class="wrap-cell"><?= View::e($r['name']) ?></td>
<td><?= (int)$r['overspeed_count'] ?></td><td><?= View::e($r['last_overspeed']) ?></td>
</tr><?php endforeach; ?>
</tbody></table></div>

<?php if ($showAudit): ?>
<h2 class="section-title">Audit log viewer</h2>
<p>Administrative activity (UTC). IP is the observed connection address.</p>
<div class="table-wrap"><table>
<thead><tr><th>Time</th><th>User</th><th>Action</th><th>Entity</th><th>Entity ID</th><th>IP</th><th>Metadata</th></tr></thead><tbody>
<?php if (!$auditLogs): ?><tr><td colspan="7">No audit entries in this date range.</td></tr><?php endif; ?>
<?php foreach ($auditLogs as $r): ?><tr>
<td><?= View::e($r['created_at']) ?></td><td class="wrap-cell"><?= View::e($r['user_name'] ?? 'System/Deleted user') ?></td>
<td><?= View::e($r['action']) ?></td><td><?= View::e($r['entity']) ?></td>
<td><?= View::e($r['entity_id'] ?? '') ?></td><td><?= View::e($r['ip'] ?? '') ?></td>
<td class="wrap-cell"><code><?= View::e($r['meta'] ?? '') ?></code></td>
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
if (typeof Chart === 'undefined') {
  document.getElementById('report-chart-feedback').hidden = false;
  document.querySelector('.chart-container').hidden = true;
} else {
const chart = new Chart(document.getElementById('dailyChart'), {
  type: 'bar',
  data: {
    labels: reportLabels,
    datasets: [
      { label: 'Distance (km)', data: reportDistances, yAxisID: 'y', backgroundColor: '#26a29b', borderRadius: 5, maxBarThickness: 36 },
      { label: 'Trips', data: reportTrips, type: 'line', yAxisID: 'y1', borderColor: '#d59a21', backgroundColor: '#d59a21', tension: .25 }
    ]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    scales: {
      y: { beginAtZero: true, title: { display: true, text: 'Distance (km)' } },
      y1: { beginAtZero: true, position: 'right', ticks: { precision: 0 }, grid: { drawOnChartArea: false }, title: { display: true, text: 'Trips' } }
    }
  }
});
function applyChartTheme() {
  const styles = getComputedStyle(document.documentElement);
  const color = styles.getPropertyValue('--muted').trim();
  const grid = styles.getPropertyValue('--line').trim();
  chart.options.plugins.legend.labels.color = color;
  for (const axis of Object.values(chart.options.scales)) {
    axis.ticks.color = color;
    axis.grid.color = grid;
    axis.title.color = color;
  }
  chart.update('none');
}
applyChartTheme();
document.addEventListener('fleettrack:theme', applyChartTheme);
}
</script>
