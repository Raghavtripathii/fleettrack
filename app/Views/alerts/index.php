<?php
declare(strict_types=1);
use App\Core\View;
?>
<h1>Alerts <span id="unread-badge" style="background:#dc2626;color:white;border-radius:999px;padding:3px 10px;font-size:14px;"><?= (int)$unread ?> unread</span></h1>
<form method="get" action="/alerts" style="display:flex;gap:12px;align-items:end;flex-wrap:wrap;">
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
<?php if (!$alerts): ?><p>No alerts match these filters.</p><?php else: ?>
<div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;">
<thead><tr><th>Time</th><th>Vehicle</th><th>Type</th><th>Message</th><th>Status / Action</th></tr></thead>
<tbody>
<?php foreach ($alerts as $alert): ?>
<tr data-alert-row="<?= (int)$alert['id'] ?>" style="border-top:1px solid #dbe2ea;">
<td><?= View::e($alert['occurred_at']) ?></td>
<td><?= View::e($alert['reg_no'] . ' â€” ' . $alert['vehicle_name']) ?></td>
<td><?= View::e(str_replace('_',' ',$alert['type'])) ?></td>
<td><?= View::e($alert['message']) ?></td>
<td><?php if ($alert['acknowledged_at']): ?>Acknowledged<?= $alert['acknowledged_name'] ? ' by '.View::e($alert['acknowledged_name']) : '' ?><?php else: ?><button type="button" class="ack-btn" data-id="<?= (int)$alert['id'] ?>">Acknowledge</button><?php endif; ?></td>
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
       feedback.textContent = 'Alert acknowledged successfully.';
       feedback.style.color = 'green';
     } catch (error) {
       button.disabled = false;
       feedback.textContent = 'Error: ' + error.message;
       feedback.style.color = 'red';
     }
   });
 });
})();
</script>

