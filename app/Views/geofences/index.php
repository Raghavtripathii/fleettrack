<?php
declare(strict_types=1);
use App\Core\View;
use App\Core\Auth;
$canManageFences = in_array(Auth::role(), ['admin', 'manager'], true);
$flash = $_SESSION['_flash_message'] ?? null;
$flashOk = $_SESSION['_flash_ok'] ?? false;
unset($_SESSION['_flash_message'], $_SESSION['_flash_ok']);
?>
<div class="page-heading"><div><h1>Geofences</h1><p>Review circular zones and vehicle assignments.</p></div></div>
<?php if ($flash): ?><div class="alert <?= $flashOk ? 'alert-success' : 'alert-error' ?>"><?= View::e($flash) ?></div><?php endif; ?>
<div class="geofence-grid<?= $canManageFences ? '' : ' read-only' ?>"><section class="panel"><h2>Zone map</h2><p class="muted"><?= $canManageFences ? 'Select a center on the map to create a zone.' : 'View configured zones.' ?></p><div id="fence-map"></div><p id="fence-map-feedback" role="status" class="muted"></p></section>
<?php if ($canManageFences): ?>
<form class="form-card" method="post" action="/geofences/create" id="fence-form"><h2>Create geofence</h2><div class="geo-fields">
    <input type="hidden" name="_csrf_token" value="<?= View::e($csrf) ?>">
    <label>Geofence name<input name="name" maxlength="100" required></label>
    <label>Center latitude<input id="center-lat" name="center_lat" type="number" step="any" min="-90" max="90" required></label>
    <label>Center longitude<input id="center-lng" name="center_lng" type="number" step="any" min="-180" max="180" required></label>
    <label>Radius (meters)<input id="radius-m" name="radius_m" type="number" min="25" max="100000" value="500" required></label>
    </div><p class="muted">Click the map or enter coordinates to set the center. Change the radius field to resize the circle.</p>
    <fieldset>
        <legend>Assign vehicles</legend>
        <?php if (!$vehicles): ?>
            <p>No active vehicles available.</p>
        <?php endif; ?>
        <?php foreach ($vehicles as $vehicle): ?>
            <label>
                <input type="checkbox" name="vehicle_ids[]" value="<?= (int)$vehicle['id'] ?>">
                <?= View::e($vehicle['reg_no'] . ' - ' . $vehicle['name']) ?>
            </label>
        <?php endforeach; ?>
        <p>Vehicles must be assigned to receive geofence alerts.</p>
    </fieldset>
    <button type="submit">Create Geofence</button>
</form>
<?php endif; ?></div>
<h2 class="section-title">Existing geofences</h2>
<?php if (!$fences): ?><p>No geofences yet.</p><?php else: ?>
<?php foreach ($fences as $fence): ?>
<details class="geofence-card"><summary>
    <strong><?= View::e($fence['name']) ?></strong> — <?= View::e($fence['radius_m']) ?> m — <?= (int)$fence['vehicle_count'] ?> assigned vehicle(s) — <span class="status-pill <?= $fence['is_active'] ? 'tone-moving' : 'tone-stopped' ?>"><?= $fence['is_active'] ? 'Active' : 'Inactive' ?></span></summary>
    <p class="muted">Center: <?= View::e($fence['center_lat']) ?>, <?= View::e($fence['center_lng']) ?></p>
    <?php if (!$canManageFences): ?>
    <p><strong>Assigned active vehicles:</strong></p><ul><?php foreach ($vehicles as $vehicle): ?><?php if (in_array((int)$vehicle['id'], $assignedVehicleIds[(int)$fence['id']] ?? [], true)): ?><li><?= View::e($vehicle['reg_no'] . ' - ' . $vehicle['name']) ?></li><?php endif; ?><?php endforeach; ?></ul>
    <?php else: ?>
    <form method="post" action="/geofences/<?= (int)$fence['id'] ?>/update">
        <input type="hidden" name="_csrf_token" value="<?= View::e($csrf) ?>">
        <label>Name<input name="name" value="<?= View::e($fence['name']) ?>" required></label>
        <label>Latitude<input name="center_lat" type="number" step="any" value="<?= View::e($fence['center_lat']) ?>" required></label>
        <label>Longitude<input name="center_lng" type="number" step="any" value="<?= View::e($fence['center_lng']) ?>" required></label>
        <label>Radius (m)<input name="radius_m" type="number" min="25" max="100000" value="<?= View::e($fence['radius_m']) ?>" required></label>
        <label><input type="checkbox" name="is_active" value="1" <?= $fence['is_active'] ? 'checked' : '' ?>> Active</label>
        <fieldset>
            <legend>Assigned vehicles</legend>
            <?php foreach ($vehicles as $vehicle): ?>
                <label>
                    <input
                        type="checkbox"
                        name="vehicle_ids[]"
                        value="<?= (int)$vehicle['id'] ?>"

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
        <input type="hidden" name="_csrf_token" value="<?= View::e($csrf) ?>"><button type="submit" class="button-danger">Delete Geofence</button>
    </form>
<?php endif; ?></details>
<?php endforeach; endif; ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(() => {
 if (typeof L === 'undefined') { document.getElementById('fence-map-feedback').textContent = 'Map unavailable. You can still enter coordinates manually.'; return; }
 const map = L.map('fence-map').setView([28.5921,77.4012],12);
 L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; OpenStreetMap'}).addTo(map);
 if (typeof ResizeObserver !== 'undefined') new ResizeObserver(() => map.invalidateSize()).observe(document.getElementById('fence-map'));
 const zones = <?= json_encode(array_map(static fn($f) => ['lat'=>(float)$f['center_lat'], 'lng'=>(float)$f['center_lng'], 'radius'=>(float)$f['radius_m']], $fences), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?: '[]' ?>;
 const zoneLayers = zones.map(zone => L.circle([zone.lat,zone.lng], {radius:zone.radius,color:'#138a70',fillOpacity:.10}).addTo(map));
 if (zoneLayers.length) map.fitBounds(L.featureGroup(zoneLayers).getBounds(), {padding:[20,20],maxZoom:14});
 if (!document.getElementById('fence-form')) return;
 let circle;
 const lat=document.getElementById('center-lat'), lng=document.getElementById('center-lng'), radius=document.getElementById('radius-m');
 function redraw(){ if(!lat.value||!lng.value||!lat.checkValidity()||!lng.checkValidity()||!radius.checkValidity())return; const c=[Number(lat.value),Number(lng.value)]; if(circle)map.removeLayer(circle); circle=L.circle(c,{radius:Number(radius.value)||500,color:'#087e80',fillOpacity:.15}).addTo(map); }
 map.on('click',e=>{lat.value=e.latlng.lat.toFixed(6);lng.value=e.latlng.lng.toFixed(6);redraw();});
 [lat,lng,radius].forEach(el=>el.addEventListener('change',redraw));
})();
</script>
