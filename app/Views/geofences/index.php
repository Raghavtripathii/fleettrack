<?php
declare(strict_types=1);
use App\Core\View;
$flash = $_SESSION['_flash_message'] ?? null;
$flashOk = $_SESSION['_flash_ok'] ?? false;
unset($_SESSION['_flash_message'], $_SESSION['_flash_ok']);
?>
<h1>Geofences</h1>
<p>Create circular zones, assign vehicles, and alert when vehicles enter or exit the zone.</p>
<?php if ($flash): ?><div class="alert <?= $flashOk ? 'alert-success' : 'alert-error' ?>"><?= View::e($flash) ?></div><?php endif; ?>
<div id="fence-map" style="height:420px;border-radius:8px;margin:16px 0;"></div>
<form method="post" action="/geofences/create" id="fence-form">
    <input type="hidden" name="_csrf_token" value="<?= View::e($csrf) ?>">
    <label>Geofence name<input name="name" maxlength="100" required></label>
    <label>Center latitude<input id="center-lat" name="center_lat" type="number" step="any" min="-90" max="90" required></label>
    <label>Center longitude<input id="center-lng" name="center_lng" type="number" step="any" min="-180" max="180" required></label>
    <label>Radius (meters)<input id="radius-m" name="radius_m" type="number" min="25" max="100000" value="500" required></label>
    <p>Click the map to set the center. Drag the circle to move it; use the radius field to resize it.</p>
    <fieldset style="border:1px solid #dbe2ea;padding:12px;margin:12px 0;border-radius:8px;">
        <legend>Assign vehicles</legend>
        <?php if (!$vehicles): ?>
            <p>No active vehicles available.</p>
        <?php endif; ?>
        <?php foreach ($vehicles as $vehicle): ?>
            <label style="display:block;padding:8px 0;">
                <input type="checkbox" name="vehicle_ids[]" value="<?= (int)$vehicle['id'] ?>" style="width:auto;">
                <?= View::e($vehicle['reg_no'] . ' - ' . $vehicle['name']) ?>
            </label>
        <?php endforeach; ?>
        <p>Vehicles must be assigned to receive geofence alerts.</p>
    </fieldset>
    <button type="submit">Create Geofence</button>
</form>
<h2>Existing Geofences</h2>
<?php if (!$fences): ?><p>No geofences yet.</p><?php else: ?>
<?php foreach ($fences as $fence): ?>
<section style="border:1px solid #dbe2ea;padding:16px;margin:14px 0;border-radius:8px;">
    <strong><?= View::e($fence['name']) ?></strong> — <?= View::e($fence['radius_m']) ?> m — <?= (int)$fence['vehicle_count'] ?> assigned vehicle(s) — <?= $fence['is_active'] ? 'Active' : 'Inactive' ?>
    <form method="post" action="/geofences/<?= (int)$fence['id'] ?>/update">
        <input type="hidden" name="_csrf_token" value="<?= View::e($csrf) ?>">
        <label>Name<input name="name" value="<?= View::e($fence['name']) ?>" required></label>
        <label>Latitude<input name="center_lat" type="number" step="any" value="<?= View::e($fence['center_lat']) ?>" required></label>
        <label>Longitude<input name="center_lng" type="number" step="any" value="<?= View::e($fence['center_lng']) ?>" required></label>
        <label>Radius (m)<input name="radius_m" type="number" min="25" max="100000" value="<?= View::e($fence['radius_m']) ?>" required></label>
        <label><input style="width:auto" type="checkbox" name="is_active" value="1" <?= $fence['is_active'] ? 'checked' : '' ?>> Active</label>
        <fieldset style="border:1px solid #dbe2ea;padding:12px;margin:12px 0;border-radius:8px;">
            <legend>Assigned vehicles</legend>
            <?php foreach ($vehicles as $vehicle): ?>
                <label style="display:block;padding:8px 0;">
                    <input
                        type="checkbox"
                        name="vehicle_ids[]"
                        value="<?= (int)$vehicle['id'] ?>"
                        style="width:auto;"
                        <?= in_array((int)$vehicle['id'], $assignedVehicleIds[(int)$fence['id']] ?? [], true) ? 'checked' : '' ?>
                    >
                    <?= View::e($vehicle['reg_no'] . ' - ' . $vehicle['name']) ?>
                </label>
            <?php endforeach; ?>
            <p>Check the vehicles to assign, then save changes.</p>
        </fieldset>
        <button type="submit">Save Changes</button>
    </form>
    <form method="post" action="/geofences/<?= (int)$fence['id'] ?>/delete" onsubmit="return confirm('Delete this geofence and its vehicle assignments?')">
        <input type="hidden" name="_csrf_token" value="<?= View::e($csrf) ?>"><button type="submit" style="background:#b91c1c">Delete Geofence</button>
    </form>
</section>
<?php endforeach; endif; ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(() => {
 const map = L.map('fence-map').setView([28.5921,77.4012],12);
 L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; OpenStreetMap'}).addTo(map);
 let circle;
 const lat=document.getElementById('center-lat'), lng=document.getElementById('center-lng'), radius=document.getElementById('radius-m');
 function redraw(){ if(!lat.value||!lng.value)return; const c=[Number(lat.value),Number(lng.value)]; if(circle)map.removeLayer(circle); circle=L.circle(c,{radius:Number(radius.value)||500,color:'#2563eb',fillOpacity:.15}).addTo(map); }
 map.on('click',e=>{lat.value=e.latlng.lat.toFixed(6);lng.value=e.latlng.lng.toFixed(6);redraw();});
 [lat,lng,radius].forEach(el=>el.addEventListener('change',redraw));
})();
</script>
