/**
 * map.js – interactive map of the library location (Leaflet.js + OpenStreetMap).
 * Coordinates and texts are read from the data-* attributes of #map,
 * so the PHP page controls the content and the language.
 */
(function () {
    'use strict';

    /**
     * Create the Leaflet map with a marker and a popup.
     */
    function initMap() {
        const el = document.getElementById('map');
        if (!el || typeof L === 'undefined') return;

        const position = [parseFloat(el.dataset.lat), parseFloat(el.dataset.lng)];

        const map = L.map(el, { scrollWheelZoom: false }).setView(position, 16);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(map);

        // Build the popup with DOM nodes (no HTML injection from data attributes).
        const popup = document.createElement('div');
        const title = document.createElement('strong');
        title.textContent = el.dataset.title;
        popup.append(title, document.createElement('br'), el.dataset.popup);

        // Pin in the site's green instead of Leaflet's default blue image.
        const pin = L.divIcon({
            className: 'map-pin',
            html: '<svg viewBox="0 0 32 44" width="32" height="44" aria-hidden="true">'
                + '<path d="M16 1C7.7 1 1 7.6 1 15.8 1 27 16 43 16 43s15-16 15-27.2C31 7.6 24.3 1 16 1z"/>'
                + '<circle cx="16" cy="16" r="6"/></svg>',
            iconSize: [32, 44],
            iconAnchor: [16, 43],
            popupAnchor: [0, -38]
        });

        L.marker(position, { icon: pin, title: el.dataset.title, alt: el.dataset.title })
            .addTo(map)
            .bindPopup(popup)
            .openPopup();

        // Enable wheel zoom only after the user clicks the map (better scrolling on touch/desktop).
        map.once('click', () => map.scrollWheelZoom.enable());
    }

    document.addEventListener('DOMContentLoaded', initMap);
})();
