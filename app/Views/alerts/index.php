<?php
declare(strict_types=1);
use App\Core\View;
use App\Core\Auth;
$canAcknowledge = in_array(Auth::role(), ['admin', 'manager'], true);
?>
<div class="page-heading"><div><h1>Alerts</h1><p>Review and acknowledge fleet events. Timestamps are UTC.</p></div><span id="unread-badge" class="status-pill tone-offline"><?= (int)$unread ?> unread</span></div>
<form method="get" action="/alerts" class="filter-bar">
    <label>Alert type<select name="type">
        <option value="">All types</option>
        <?php foreach (['overspeed'=>'Overspeed','geofence_enter'=>'Geofence enter','geofence_exit'=>'Geofence exit','idle'=>'Idle too long','offline'=>'Offline'] as $key=>$label): ?>
        <option value="<?= View::e($key) ?>" <?= $type===$key?'selected':'' ?>><?= View::e($label) ?></option>
        <?php endforeach; ?>
    </select></label>
    <label>Status<select name="status"><option value="unacknowledged" <?= $status==='unacknowledged'?'selected':'' ?>>Unread</option><option value="acknowledged" <?= $status==='acknowledged'?'selected':'' ?>>Acknowledged</option><option value="all" <?= $status==='all'?'selected':'' ?>>All</option></select></label>
    <button type="submit">Filter</button>
</form>
<p id="ack-feedback" role="status"></p>
<?php if (!$alerts): ?><p class="panel empty-cell">No alerts match these filters.</p><?php else: ?>
<div class="table-wrap"><table>
<thead><tr><th>Time</th><th>Vehicle</th><th>Type</th><th>Message</th><th>Status / Action</th></tr></thead>
<tbody>
<?php foreach ($alerts as $alert): ?>
<tr data-alert-row="<?= (int)$alert['id'] ?>">
<td><?= View::e($alert['occurred_at']) ?></td>
<td class="wrap-cell"><?= View::e($alert['reg_no'] . ' — ' . $alert['vehicle_name']) ?></td>
<td><span class="status-pill <?= in_array($alert['type'], ['overspeed','offline'], true) ? 'tone-offline' : ($alert['type'] === 'idle' ? 'tone-idle' : 'tone-neutral') ?>"><?= View::e(str_replace('_',' ',$alert['type'])) ?></span></td>
<td class="wrap-cell"><?= View::e($alert['message']) ?></td>
<td><?php if ($alert['acknowledged_at']): ?>Acknowledged<?= $alert['acknowledged_name'] ? ' by '.View::e($alert['acknowledged_name']) : '' ?><?php elseif ($canAcknowledge): ?><button type="button" class="ack-btn" data-id="<?= (int)$alert['id'] ?>">Acknowledge</button><?php else: ?>Unread<?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<script>
(() => {
 const token = <?= json_encode($csrf, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;

 document.querySelectorAll('.ack-btn').forEach(button => {
   button.addEventListener('click', async () => {
     button.disabled = true;
     const feedback = document.getElementById('ack-feedback');

     try {
       const response = await fetch('/api/v1/alerts/' + button.dataset.id + '/ack', {
         method: 'POST',
         credentials: 'same-origin',
         headers: {
           'Content-Type': 'application/json',
           'Accept': 'application/json',
           'X-Requested-With': 'XMLHttpRequest'
         },
         body: JSON.stringify({ _csrf_token: token })
       });

       const data = await response.json();

       if (!response.ok || !data.ok) {
         throw new Error(data.error || ('Request failed: HTTP ' + response.status));
       }

       button.parentElement.textContent = 'Acknowledged';
       const row = button.closest('tr');
       if (row) row.style.opacity = '.65';

       document.getElementById('unread-badge').textContent = data.unread + ' unread';
       document.getElementById('nav-alert-badge').textContent = data.unread;
       document.getElementById('topbar-alert-count').textContent = data.unread;
       feedback.textContent = 'Alert acknowledged successfully.';
       feedback.className = 'alert alert-success';
     } catch (error) {
       button.disabled = false;
       feedback.textContent = 'Error: ' + error.message;
       feedback.className = 'alert alert-error';
     }
   });
 });
})();
</script>

