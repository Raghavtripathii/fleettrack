<section class="tracking-page">
    <div class="tracking-heading">
        <div>
            <h1>Live Fleet Tracking</h1>
            <p>Monitor vehicle locations and fleet activity in real time.</p>
        </div>
        <div class="tracking-live" id="trackingLive" data-state="loading" role="status">
            <span class="live-dot"></span>
            <span id="trackingLiveText">Connecting</span>
        </div>
    </div>

    <div class="tracking-stats">
        <div class="tracking-stat">
            <span class="stat-label">Total Vehicles</span>
            <strong id="totalVehicles">--</strong>
        </div>
        <div class="tracking-stat">
            <span class="stat-label">Moving</span>
            <strong id="movingVehicles">--</strong>
        </div>
        <div class="tracking-stat">
            <span class="stat-label">Idle</span>
            <strong id="idleVehicles">--</strong>
        </div>
        <div class="tracking-stat">
            <span class="stat-label">Stopped</span>
            <strong id="stoppedVehicles">--</strong>
        </div>
        <div class="tracking-stat">
            <span class="stat-label">Offline</span>
            <strong id="offlineVehicles">--</strong>
        </div>
    </div>

    <div class="tracking-toolbar">
        <input
            type="search"
            id="vehicleSearch"
            placeholder="Search registration, vehicle, or driver..."
            aria-label="Search vehicles"
        >

        <select id="statusFilter" aria-label="Filter by status">
            <option value="all">All statuses</option>
            <option value="moving">Moving</option>
            <option value="idle">Idle</option>
            <option value="stopped">Stopped</option>
            <option value="offline">Offline</option>
        </select>

        <button type="button" id="refreshTracking" class="tracking-refresh">
            Refresh now
        </button>
    </div>

    <div class="tracking-grid">
        <div class="tracking-map-panel">
            <div class="panel-heading">
                <h2>Fleet Map</h2>
                <span id="mapUpdateLabel">Waiting for GPS data...</span>
            </div>
            <div id="fleetMap" aria-label="Live vehicle location map"></div>
            <div class="map-legend"><span><i class="status-dot dot-moving"></i>Moving</span><span><i class="status-dot dot-idle"></i>Idle</span><span><i class="status-dot dot-stopped"></i>Stopped</span><span><i class="status-dot dot-offline"></i>Offline</span></div>
            <div id="trackingMessage" class="tracking-message" role="status">
                Loading fleet data...
            </div>
        </div>

        <div class="tracking-list-panel">
            <div class="panel-heading">
                <h2>Vehicles</h2>
                <span id="vehicleCountLabel">0 vehicles</span>
            </div>
            <div id="vehicleList" class="vehicle-list">
                <div class="vehicle-placeholder">Loading vehicles...</div>
            </div>
        </div>
    </div>
</section>

<link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
    crossorigin=""
>

<link rel="stylesheet" href="/assets/css/live-tracking.css?v=1.2">

<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin=""
></script>

<script src="/assets/js/fleet-polling.js?v=1.2" defer></script>
<script src="/assets/js/live-tracking.js?v=1.2" defer></script>