import * as L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

// Vite changes asset paths, which breaks Leaflet's default marker images. Point them at the bundled files.
delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

export { L };

/**
 * Create a Leaflet map with OpenStreetMap tiles.
 * config = { lat, lng, zoom, tileUrl, attribution }
 */
export function createMap(element, config) {
    const map = L.map(element).setView([config.lat, config.lng], config.zoom);

    L.tileLayer(config.tileUrl, {
        maxZoom: 19,
        attribution: config.attribution,
    }).addTo(map);

    return map;
}