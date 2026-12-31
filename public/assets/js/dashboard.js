(() => {
    'use strict';
    const byId = id => document.getElementById(id);
    const statuses = ['moving', 'idle', 'stopped', 'offline'];
    const feedback = byId('overview-feedback');
    const refresh = byId('overview-refresh');
    const body = byId('overview-vehicles');
    let previous = null;
    let lastSuccess = null;
    const statusOf = vehicle => statuses.includes(vehicle.status) ? vehicle.status : 'offline';
    function cell(row, text) {
        const td = document.createElement('td');
        td.textContent = text;
        row.append(td);
        return td;
    }
    function empty(message) {
        const tr = document.createElement('tr');
        const td = cell(tr, message);
        td.colSpan = 5;
        td.className = 'empty-cell';
        body.replaceChildren(tr);
    }
    function render(vehicles) {
        const counts = Object.fromEntries(statuses.map(s => [s, 0]));
        vehicles.forEach(v => counts[statusOf(v)]++);
        byId('overview-total').textContent = vehicles.length;
        byId('donut-total').textContent = vehicles.length;
        let start = 0;
        const bands = [];
        statuses.forEach(s => {
            byId('overview-' + s).textContent = counts[s];
            byId('legend-' + s).textContent = counts[s];
            const end = start + (vehicles.length ? counts[s] / vehicles.length * 100 : 0);
            if (counts[s]) bands.push('var(--' + s + ') ' + start + '% ' + end + '%');
            start = end;
        });
        const donut = byId('fleet-donut');
        donut.style.background = bands.length ? 'conic-gradient(' + bands.join(',') + ')' : 'var(--line)';
        donut.setAttribute('aria-label', 'Fleet status: ' + statuses.map(s => counts[s] + ' ' + s).join(', '));
        body.replaceChildren();
        if (!vehicles.length) { empty('No vehicles registered yet.'); return; }
        const sorted = [...vehicles].sort((a, b) => String(b.last_ping_at || '').localeCompare(String(a.last_ping_at || ''))).slice(0, 6);
        sorted.forEach(v => {
            const row = document.createElement('tr');
            const vehicle = cell(row, '');
            vehicle.className = 'wrap-cell';
            const link = document.createElement('a');
            link.href = '/vehicles/' + encodeURIComponent(String(v.id));
            link.textContent = String(v.reg_no || 'Vehicle');
            vehicle.append(link);
            const name = document.createElement('small');
            name.className = 'table-subtitle';
            name.textContent = String(v.name || '');
            vehicle.append(name);
            cell(row, v.driver_name || 'Unassigned').className = 'wrap-cell';
            const status = cell(row, '');
            const badge = document.createElement('span');
            badge.className = 'status-pill tone-' + statusOf(v);
            badge.textContent = statusOf(v);
            status.append(badge);
            cell(row, v.speed_kmh == null || !Number.isFinite(Number(v.speed_kmh)) ? '—' : Number(v.speed_kmh).toFixed(1) + ' km/h');
            cell(row, v.last_ping_at || 'No GPS update');
            body.append(row);
        });
    }
    const poller = window.createFleetPoller({
        interval: 30000,
        onStart() { refresh.disabled = true; if (!lastSuccess) feedback.textContent = 'Loading fleet status…'; },
        onData(vehicles) {
            const signature = JSON.stringify(vehicles.map(v => [
                v.id, v.reg_no, v.name, v.driver_name, v.status, v.speed_kmh, v.last_ping_at
            ]));
            if (signature !== previous) {
                const focused = body.contains(document.activeElement) ? document.activeElement.href : null;
                render(vehicles);
                if (focused) [...body.querySelectorAll('a')].find(link => link.href === focused)?.focus({preventScroll: true});
                previous = signature;
            }
            lastSuccess = new Date().toLocaleTimeString();
            feedback.classList.remove('error');
            feedback.textContent = 'Updated ' + lastSuccess + ' · refreshes every 30 seconds while visible.';
        },
        onError(wait) {
            feedback.classList.add('error');
            const next = ' Retrying in ' + wait / 1000 + ' seconds.';
            feedback.textContent = (lastSuccess ? 'Refresh failed. Showing data from ' + lastSuccess + '.' : 'Fleet data unavailable. Try refreshing or signing in again.') + next;
            if (!lastSuccess) empty('Could not load fleet data.');
        },
        onPause() { feedback.textContent = 'Automatic refresh paused while this tab is hidden.'; },
        onFinish() { refresh.disabled = false; }
    });
    refresh.addEventListener('click', poller.refresh);
    poller.refresh();
})();
