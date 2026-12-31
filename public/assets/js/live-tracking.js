(() => {
    "use strict";

    const REFRESH_INTERVAL = 5000;

    const elements = {
        total: document.getElementById("totalVehicles"),
        moving: document.getElementById("movingVehicles"),
        idle: document.getElementById("idleVehicles"),
        stopped: document.getElementById("stoppedVehicles"),
        offline: document.getElementById("offlineVehicles"),
        search: document.getElementById("vehicleSearch"),
        filter: document.getElementById("statusFilter"),
        refresh: document.getElementById("refreshTracking"),
        list: document.getElementById("vehicleList"),
        count: document.getElementById("vehicleCountLabel"),
        update: document.getElementById("mapUpdateLabel"),
        message: document.getElementById("trackingMessage"),
        live: document.getElementById("trackingLive"),
        liveText: document.getElementById("trackingLiveText")
    };

    let map = null;
    let markers = new Map();
    let latestVehicles = [];
    let selectedVehicleId = null;
    let lastSuccess = null;
    let fleetSignature = null;
    let listSignature = null;
    let hasAutoFitted = false;

    function escapeHtml(value) {
        return String(value ?? "").replace(/[&<>"']/g, character => ({
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#039;"
        })[character]);
    }

    function normalizeStatus(status) {
        const value = String(status || "offline").toLowerCase();
        return ["moving", "idle", "stopped", "offline"].includes(value)
            ? value
            : "offline";
    }

    function formatSpeed(speed) {
        if (speed == null) return "--";
        const value = Number(speed);
        return Number.isFinite(value) ? `${value.toFixed(1)} km/h` : "--";
    }

    function formatLastPing(value) {
        if (!value) return "No GPS update";

        const date = new Date(String(value).replace(" ", "T") + (/Z$|[+-]\d{2}:\d{2}$/.test(String(value)) ? "" : "Z"));
        if (Number.isNaN(date.getTime())) return String(value);

        return date.toLocaleString();
    }

    function initMap() {
        if (typeof L === "undefined") {
            elements.message.textContent =
                "Map library failed to load. Check your internet connection.";
            elements.message.classList.add("error");
            return;
        }

        map = L.map("fleetMap").setView([28.6139, 77.2090], 10);
        if (typeof ResizeObserver !== "undefined") new ResizeObserver(() => map.invalidateSize()).observe(document.getElementById("fleetMap"));

        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; OpenStreetMap contributors"
        }).addTo(map);
    }

    function getCoordinates(vehicle) {
        const lat = Number(vehicle.lat);
        const lng = Number(vehicle.lng);

        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return null;
        if (lat < -90 || lat > 90 || lng < -180 || lng > 180) return null;
        if (vehicle.lat == null || vehicle.lng == null || String(vehicle.lat).trim() === "" || String(vehicle.lng).trim() === "") return null;

        return [lat, lng];
    }

    function markerIcon(status) {
        return L.divIcon({
            className: "",
            html: `<div class="vehicle-marker ${status}" style="width:16px;height:16px"></div>`,
            iconSize: [22, 22],
            iconAnchor: [11, 11]
        });
    }

    function markerPopup(vehicle) {
        return `
            <div>
                <strong>${escapeHtml(vehicle.reg_no)}</strong><br>
                ${escapeHtml(vehicle.name)}<br>
                Driver: ${escapeHtml(vehicle.driver_name || "Unassigned")}<br>
                Speed: ${escapeHtml(formatSpeed(vehicle.speed_kmh))}<br>
                Status: ${escapeHtml(normalizeStatus(vehicle.status))}<br>
                Updated: ${escapeHtml(formatLastPing(vehicle.last_ping_at))}
            </div>
        `;
    }

    function updateMarkers(vehicles) {
        if (!map) return;

        const activeIds = new Set();

        vehicles.forEach(vehicle => {
            const id = String(vehicle.id);
            const coords = getCoordinates(vehicle);

            if (!coords) {
                if (markers.has(id)) {
                    map.removeLayer(markers.get(id).marker);
                    markers.delete(id);
                }
                return;
            }

            activeIds.add(id);
            const status = normalizeStatus(vehicle.status);

            const popup = markerPopup(vehicle);
            if (markers.has(id)) {
                const entry = markers.get(id);
                if (entry.coords[0] !== coords[0] || entry.coords[1] !== coords[1]) entry.marker.setLatLng(coords);
                if (entry.status !== status) entry.marker.setIcon(markerIcon(status));
                if (entry.popup !== popup) entry.marker.setPopupContent(popup);
                Object.assign(entry, {coords, status, popup});
            } else {
                const marker = L.marker(coords, {
                    icon: markerIcon(status)
                }).addTo(map);

                marker.bindPopup(popup);
                markers.set(id, {marker, coords, status, popup});
            }
        });

        for (const [id, entry] of markers.entries()) {
            if (!activeIds.has(id)) {
                map.removeLayer(entry.marker);
                markers.delete(id);
            }
        }

        if (!hasAutoFitted && markers.size > 0) {
            const group = L.featureGroup(Array.from(markers.values(), entry => entry.marker));
            map.fitBounds(group.getBounds().pad(0.15), { maxZoom: 13 });
            hasAutoFitted = true;
        }
    }

    function updateSummary(vehicles) {
        const counts = {
            moving: 0,
            idle: 0,
            stopped: 0,
            offline: 0
        };

        vehicles.forEach(vehicle => {
            counts[normalizeStatus(vehicle.status)]++;
        });

        elements.total.textContent = vehicles.length;
        elements.moving.textContent = counts.moving;
        elements.idle.textContent = counts.idle;
        elements.stopped.textContent = counts.stopped;
        elements.offline.textContent = counts.offline;
    }

    function getFilteredVehicles() {
        const query = elements.search.value.trim().toLowerCase();
        const status = elements.filter.value;

        return latestVehicles.filter(vehicle => {
            const searchable = [
                vehicle.reg_no,
                vehicle.name,
                vehicle.driver_name,
                vehicle.type
            ].join(" ").toLowerCase();

            const matchesSearch = !query || searchable.includes(query);
            const matchesStatus =
                status === "all" || normalizeStatus(vehicle.status) === status;

            return matchesSearch && matchesStatus;
        });
    }

    function renderVehicleList() {
        const vehicles = getFilteredVehicles();

        elements.count.textContent =
            `${vehicles.length} of ${latestVehicles.length} vehicles`;

        const signature = JSON.stringify([selectedVehicleId, vehicles.map(v => [
            v.id, v.reg_no, v.name, v.type, v.driver_name, v.status, v.speed_kmh, v.ignition, v.last_ping_at
        ])]);
        if (signature === listSignature) return;
        listSignature = signature;
        if (vehicles.length === 0) {
            elements.list.innerHTML =
                '<div class="vehicle-placeholder">No vehicles match your search.</div>';
            return;
        }

        const focusedId = document.activeElement?.dataset.vehicleId;
        elements.list.innerHTML = vehicles.map(vehicle => {
            const status = normalizeStatus(vehicle.status);
            const selected = String(vehicle.id) === String(selectedVehicleId);

            return `
                <button
                    type="button"
                    class="vehicle-card ${selected ? "selected" : ""}"
                    data-vehicle-id="${escapeHtml(vehicle.id)}"
                    aria-pressed="${selected}"
                >
                    <div class="vehicle-card-top">
                        <span class="vehicle-card-title">
                            ${escapeHtml(vehicle.reg_no)}
                        </span>
                        <span class="vehicle-status status-${status}">
                            ${status}
                        </span>
                    </div>

                    <div class="vehicle-card-subtitle">
                        ${escapeHtml(vehicle.name || vehicle.type || "Vehicle")}
                    </div>

                    <div class="vehicle-card-details">
                        <span>Driver: ${escapeHtml(vehicle.driver_name || "Unassigned")}</span>
                        <span>Speed: ${escapeHtml(formatSpeed(vehicle.speed_kmh))}</span>
                        <span>Ignition: ${Number(vehicle.ignition) === 1 ? "ON" : "OFF"}</span>
                    </div>

                    <div class="vehicle-card-subtitle" style="margin-top:9px">
                        GPS: ${escapeHtml(formatLastPing(vehicle.last_ping_at))}
                    </div>
                </button>
            `;
        }).join("");
        if (focusedId) [...elements.list.querySelectorAll("[data-vehicle-id]")].find(card => card.dataset.vehicleId === focusedId)?.focus({preventScroll:true});
    }

    function focusVehicle(id) {
        selectedVehicleId = String(id);

        const marker = markers.get(String(id))?.marker;
        if (marker && map) {
            map.setView(marker.getLatLng(), 15);
            marker.openPopup();
        }

        renderVehicleList();
    }

    const poller = window.createFleetPoller({
        interval: REFRESH_INTERVAL,
        onStart() {
            elements.refresh.disabled = true;
            if (!lastSuccess) elements.refresh.textContent = "Refreshing...";
        },
        onData(vehicles) {
            const signature = JSON.stringify(vehicles.map(v => [
                v.id, v.reg_no, v.name, v.type, v.driver_name, v.status, v.lat, v.lng, v.speed_kmh, v.ignition, v.last_ping_at
            ]));
            latestVehicles = vehicles;
            if (fleetSignature !== signature) {
                updateSummary(vehicles);
                updateMarkers(vehicles);
                renderVehicleList();
                fleetSignature = signature;
            }
            lastSuccess = new Date().toLocaleTimeString();
            elements.live.dataset.state = "live";
            elements.liveText.textContent = "Live";
            elements.update.textContent = "Updated " + lastSuccess;
            elements.message.textContent = map
                ? "Live data loaded. Refreshes every 5 seconds while visible."
                : "Fleet data loaded. Map library unavailable.";
            elements.message.classList.toggle("error", !map);
        },
        onError(wait) {
            elements.live.dataset.state = "error";
            elements.liveText.textContent = lastSuccess ? "Stale data" : "Unavailable";
            elements.message.textContent = (lastSuccess
                ? "Refresh failed. Showing data from " + lastSuccess + "."
                : "Unable to load fleet data. Check login and API availability.") + " Retrying in " + wait / 1000 + " seconds.";
            elements.message.classList.add("error");
            if (!lastSuccess) {
                listSignature = null;
                elements.list.innerHTML = '<div class="vehicle-placeholder">Fleet data is currently unavailable.</div>';
            }
        },
        onPause() {
            elements.live.dataset.state = "paused";
            elements.liveText.textContent = "Paused";
        },
        onFinish() {
            elements.refresh.disabled = false;
            elements.refresh.textContent = "Refresh now";
        }
    });

    document.addEventListener("DOMContentLoaded", () => {
        initMap();

        elements.search.addEventListener("input", renderVehicleList);
        elements.filter.addEventListener("change", renderVehicleList);
        elements.refresh.addEventListener("click", poller.refresh);

        elements.list.addEventListener("click", event => {
            const card = event.target.closest("[data-vehicle-id]");
            if (card) {
                focusVehicle(card.dataset.vehicleId);
            }
        });

        poller.refresh();
    });
})();