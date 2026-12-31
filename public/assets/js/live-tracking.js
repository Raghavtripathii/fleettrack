(() => {
    "use strict";

    const API_URL = "/api/v1/fleet/live";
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
    let refreshInProgress = false;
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
        if (vehicle.lat === null || vehicle.lng === null) return null;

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
                    map.removeLayer(markers.get(id));
                    markers.delete(id);
                }
                return;
            }

            activeIds.add(id);
            const status = normalizeStatus(vehicle.status);

            if (markers.has(id)) {
                const marker = markers.get(id);
                marker.setLatLng(coords);
                marker.setIcon(markerIcon(status));
                marker.setPopupContent(markerPopup(vehicle));
            } else {
                const marker = L.marker(coords, {
                    icon: markerIcon(status)
                }).addTo(map);

                marker.bindPopup(markerPopup(vehicle));
                markers.set(id, marker);
            }
        });

        for (const [id, marker] of markers.entries()) {
            if (!activeIds.has(id)) {
                map.removeLayer(marker);
                markers.delete(id);
            }
        }

        if (!hasAutoFitted && markers.size > 0) {
            const group = L.featureGroup(Array.from(markers.values()));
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

        const marker = markers.get(String(id));
        if (marker && map) {
            map.setView(marker.getLatLng(), 15);
            marker.openPopup();
        }

        renderVehicleList();
    }

    async function loadFleet() {
        if (refreshInProgress) return;

        refreshInProgress = true;
        elements.refresh.disabled = true;
        elements.refresh.textContent = "Refreshing...";

        try {
            const response = await fetch(API_URL, {
                method: "GET",
                credentials: "same-origin",
                headers: {
                    "Accept": "application/json",
                    "X-Requested-With": "XMLHttpRequest"
                },
                cache: "no-store"
            });

            if (!response.ok) {
                throw new Error(`Server returned HTTP ${response.status}`);
            }

            const data = await response.json();

            if (!data.success || !Array.isArray(data.vehicles)) {
                throw new Error("Unexpected API response format.");
            }

            latestVehicles = data.vehicles;
            elements.live.dataset.state = "live";
            elements.liveText.textContent = "Live";
            updateSummary(latestVehicles);
            updateMarkers(latestVehicles);
            renderVehicleList();

            const now = new Date().toLocaleTimeString();
            elements.update.textContent = `Updated ${now}`;
            elements.message.textContent = map
                ? `Live data loaded. Automatic refresh every ${REFRESH_INTERVAL / 1000} seconds.`
                : "Fleet data loaded. Map library unavailable.";
            elements.message.classList.toggle("error", !map);

        } catch (error) {
            console.error("FleetTrack live tracking error:", error);
            elements.live.dataset.state = "error";
            elements.liveText.textContent = latestVehicles.length ? "Stale data" : "Unavailable";

            elements.message.textContent =
                `Unable to load live fleet data: ${error.message}. Check login and API availability.`;
            elements.message.classList.add("error");

            if (latestVehicles.length === 0) {
                elements.list.innerHTML =
                    '<div class="vehicle-placeholder">Fleet data is currently unavailable.</div>';
            }
        } finally {
            refreshInProgress = false;
            elements.refresh.disabled = false;
            elements.refresh.textContent = "Refresh now";
        }
    }

    document.addEventListener("DOMContentLoaded", () => {
        initMap();

        elements.search.addEventListener("input", renderVehicleList);
        elements.filter.addEventListener("change", renderVehicleList);
        elements.refresh.addEventListener("click", loadFleet);

        elements.list.addEventListener("click", event => {
            const card = event.target.closest("[data-vehicle-id]");
            if (card) {
                focusVehicle(card.dataset.vehicleId);
            }
        });

        loadFleet();
        window.setInterval(loadFleet, REFRESH_INTERVAL);
    });
})();