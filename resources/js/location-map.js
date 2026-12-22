import { L, createMap } from './lib/map';

document.querySelectorAll('[data-location-map]').forEach((element) => {
    const config = JSON.parse(element.dataset.locationMap);
    const map = createMap(element, config);
    L.marker([config.lat, config.lng]).addTo(map);
});