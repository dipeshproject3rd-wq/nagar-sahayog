import { L, createMap } from './lib/map';

const element = document.getElementById('admin-map');

if (element) {
    const map = createMap(element, JSON.parse(element.dataset.map));
    const layer = L.layerGroup().addTo(map);
    const filters = document.getElementById('map-filters');
    const counter = document.getElementById('map-count');

    const popupContent = (complaint) => {
        const wrapper = document.createElement('div');
        const link = document.createElement('a');
        link.href = complaint.url;
        link.textContent = complaint.reference;
        link.style.fontWeight = '600';
        const details = document.createElement('div');
        details.textContent = `${complaint.category} · ${complaint.status_label} · ${complaint.reported}`;
        wrapper.append(link, details);
        return wrapper;
    };

    const loadComplaints = async () => {
        counter.textContent = 'Loading…';
        const params = new URLSearchParams(new FormData(filters));
        const response = await fetch(`${element.dataset.url}?${params}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            counter.textContent = 'Could not load complaints. Reload the page.';
            return;
        }

        const { complaints } = await response.json();
        layer.clearLayers();

        const points = complaints.map((complaint) => {
            L.circleMarker([complaint.lat, complaint.lng], {
                radius: 8,
                color: '#ffffff',
                weight: 2,
                fillColor: complaint.color,
                fillOpacity: 0.9,
            })
                .bindPopup(() => popupContent(complaint))
                .addTo(layer);

            return [complaint.lat, complaint.lng];
        });

        counter.textContent = `${complaints.length} complaint(s) shown`;

        if (points.length > 0) {
            map.fitBounds(points, { padding: [30, 30], maxZoom: 17 });
        }
    };

    filters.addEventListener('change', loadComplaints);
    loadComplaints();
}