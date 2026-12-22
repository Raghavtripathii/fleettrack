
(() => {
    'use strict';

    const points = window.fleetTrackTrip || [];
    const mapElement = document.getElementById('trip-map');

    if (!mapElement || !window.L) {
        return;
    }

    const map = L.map(mapElement);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    if (!points.length) {
        map.setView([20.5937, 78.9629], 5);
        return;
    }

    const coordinates = points.map(p => [p.lat, p.lng]);

    const route = L.polyline(coordinates, {
        color: '#2563eb',
        weight: 5
    }).addTo(map);

    map.fitBounds(route.getBounds(), { padding: [20, 20] });

    const marker = L.marker(coordinates[0]).addTo(map);

    const slider = document.getElementById('trip-slider');
    const play = document.getElementById('play-trip');
    const pause = document.getElementById('pause-trip');
    const position = document.getElementById('trip-position');
    const info = document.getElementById('trip-point-info');

    let current = 0;
    let timer = null;

    function render(index) {
        current = Math.max(0, Math.min(points.length - 1, index));

        const point = points[current];

        marker.setLatLng([point.lat, point.lng]);

        slider.value = current;
        position.textContent = `Point ${current + 1} / ${points.length}`;

        info.textContent =
            `Time: ${point.time} | Speed: ${point.speed} km/h | ` +
            `Location: ${point.lat}, ${point.lng}`;
    }

    function stop() {
        if (timer !== null) {
            clearInterval(timer);
            timer = null;
        }
    }

    function start() {
        stop();

        if (points.length < 2) {
            return;
        }

        if (current >= points.length - 1) {
            render(0);
        }

        timer = setInterval(() => {
            if (current >= points.length - 1) {
                stop();
                return;
            }

            render(current + 1);
        }, 700);
    }

    slider.addEventListener('input', () => {
        stop();
        render(Number(slider.value));
    });

    play.addEventListener('click', start);
    pause.addEventListener('click', stop);

    render(0);
})();
