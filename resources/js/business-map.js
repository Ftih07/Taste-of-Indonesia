import { MarkerClusterer } from '@googlemaps/markerclusterer';

/**
 * Home page map: every business with coordinates, clustered into numbered
 * circles when zoomed out; names appear on the pins only when zoomed in.
 * The Maps script loads when the section scrolls into view.
 *
 * Google objects live in this closure, not on the Alpine component: Alpine's
 * reactive proxies break them.
 */
const BRAND = '#ff8243';
const BRAND_DARK = '#c74c13';
const LABEL_ZOOM = 14;

let mapsPromise = null;

function loadGoogleMaps(key) {
    mapsPromise ??= new Promise((resolve, reject) => {
        if (window.google?.maps?.Map) {
            resolve();
            return;
        }
        const callback = '__toiMapsReady';
        window[callback] = () => resolve();
        const script = document.createElement('script');
        script.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(key)}&loading=async&callback=${callback}`;
        script.async = true;
        script.onerror = () => {
            mapsPromise = null;
            reject(new Error('maps'));
        };
        document.head.appendChild(script);
    });

    return mapsPromise;
}

const escape = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

const svgUrl = (svg) => 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg);

const PIN = svgUrl(`<svg xmlns="http://www.w3.org/2000/svg" width="32" height="40" viewBox="0 0 32 40">
    <path d="M16 39s13-12.2 13-23A13 13 0 0 0 3 16c0 10.8 13 23 13 23z" fill="${BRAND}" stroke="#fff" stroke-width="2"/>
    <circle cx="16" cy="16" r="5" fill="#fff"/></svg>`);

const PIN_ACTIVE = svgUrl(`<svg xmlns="http://www.w3.org/2000/svg" width="32" height="40" viewBox="0 0 32 40">
    <path d="M16 39s13-12.2 13-23A13 13 0 0 0 3 16c0 10.8 13 23 13 23z" fill="${BRAND_DARK}" stroke="#fff" stroke-width="2"/>
    <circle cx="16" cy="16" r="5" fill="#fff"/></svg>`);

const USER_DOT = svgUrl(`<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 22 22">
    <circle cx="11" cy="11" r="10" fill="#2563eb" fill-opacity=".2"/><circle cx="11" cy="11" r="6" fill="#2563eb" stroke="#fff" stroke-width="2.5"/></svg>`);

function clusterIcon(count) {
    const size = count < 10 ? 46 : count < 50 ? 54 : 62;
    const r = size / 2;

    return {
        url: svgUrl(`<svg xmlns="http://www.w3.org/2000/svg" width="${size}" height="${size}" viewBox="0 0 ${size} ${size}">
            <circle cx="${r}" cy="${r}" r="${r}" fill="${BRAND}" fill-opacity=".25"/>
            <circle cx="${r}" cy="${r}" r="${r - 6}" fill="${BRAND}" stroke="#fff" stroke-width="2"/></svg>`),
        scaledSize: new google.maps.Size(size, size),
        anchor: new google.maps.Point(r, r),
    };
}

function distanceKm(a, b) {
    const rad = (deg) => (deg * Math.PI) / 180;
    const dLat = rad(b.lat - a.lat);
    const dLng = rad(b.lng - a.lng);
    const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(dLng / 2) ** 2;

    return 6371 * 2 * Math.asin(Math.sqrt(h));
}

function cardHtml(place, here) {
    const stars = place.rating
        ? `<span class="text-saffron">★</span> <span class="font-semibold text-ink">${place.rating}</span> <span>(${place.reviews})</span>`
        : '<span>No reviews yet</span>';
    const meta = [place.type, place.city, here ? `${distanceKm(here, place).toFixed(1)} km away` : null].filter(Boolean).map(escape).join(' · ');
    const directions = `https://www.google.com/maps/dir/?api=1&destination=${place.lat},${place.lng}`;

    return `<div class="w-64 font-sans text-ink">
        ${place.image ? `<img src="${escape(place.image)}" alt="" class="h-28 w-full rounded-xl bg-sand object-cover" onerror="this.remove()">` : ''}
        <p class="mt-3 font-display text-lg font-bold leading-tight">${escape(place.name)}</p>
        <p class="mt-1 text-xs text-ink-muted">${meta}</p>
        <p class="mt-1 text-xs text-ink-muted">${stars}</p>
        <div class="mt-3 flex flex-wrap gap-2">
            <a href="${escape(place.url)}" class="rounded-full bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-600">${place.takes_online_orders ? 'Order online' : 'View details'}</a>
            <a href="${directions}" target="_blank" rel="noopener" class="rounded-full px-3 py-1.5 text-xs font-semibold text-ink ring-1 ring-ink/15 hover:bg-sand">Directions</a>
        </div>
    </div>`;
}

export function registerBusinessMap(Alpine) {
    Alpine.data('businessMap', ({ key, dataUrl }) => {
        let map;
        let clusterer;
        let infoWindow;
        let userMarker;
        let circle;
        let here = null;
        let activeMarker = null;
        const markers = new Map();

        return {
            status: 'idle', // idle → loading → ready | error
            locating: false,
            located: false,
            radius: 25,
            error: null,
            places: [],
            visible: [],

            init() {
                const observer = new IntersectionObserver((entries) => {
                    if (entries.some((entry) => entry.isIntersecting)) {
                        observer.disconnect();
                        this.start();
                    }
                }, { rootMargin: '200px' });
                observer.observe(this.$el);
            },

            async start() {
                this.status = 'loading';
                try {
                    const [{ data }] = await Promise.all([window.axios.get(dataUrl), loadGoogleMaps(key)]);
                    this.places = data;
                    this.draw();
                    this.status = 'ready';
                } catch {
                    this.status = 'error';
                }
            },

            draw() {
                map = new google.maps.Map(this.$refs.map, {
                    center: { lat: -25.3, lng: 133.8 },
                    zoom: 4,
                    mapTypeControl: false,
                    streetViewControl: false,
                    fullscreenControl: true,
                    clickableIcons: false,
                    gestureHandling: 'cooperative',
                    // Fewer Google pins so ours stand out.
                    styles: [
                        { featureType: 'poi', stylers: [{ visibility: 'off' }] },
                        { featureType: 'transit', stylers: [{ visibility: 'off' }] },
                    ],
                });
                infoWindow = new google.maps.InfoWindow({ maxWidth: 290 });
                infoWindow.addListener('closeclick', () => this.highlight(null));

                const bounds = new google.maps.LatLngBounds();
                for (const place of this.places) {
                    const marker = new google.maps.Marker({
                        position: { lat: place.lat, lng: place.lng },
                        title: place.name,
                        icon: { url: PIN, scaledSize: new google.maps.Size(32, 40), anchor: new google.maps.Point(16, 39), labelOrigin: new google.maps.Point(16, 53) },
                    });
                    marker.addListener('click', () => this.open(place.id));
                    markers.set(place.id, { marker, place });
                    bounds.extend(marker.getPosition());
                }

                clusterer = new MarkerClusterer({
                    map,
                    markers: [...markers.values()].map((entry) => entry.marker),
                    renderer: {
                        render: ({ count, position }) => new google.maps.Marker({
                            position,
                            icon: clusterIcon(count),
                            label: { text: String(count), color: '#fff', fontSize: '13px', fontWeight: '700' },
                            title: `${count} places, zoom in to see them`,
                            zIndex: 1000 + count,
                        }),
                    },
                });

                if (!bounds.isEmpty()) {
                    map.fitBounds(bounds, 48);
                }

                map.addListener('zoom_changed', () => this.labels());
                map.addListener('idle', () => this.refreshList());
            },

            /** Names only when zoomed in, so pins never stack under overlapping labels. */
            labels() {
                const show = map.getZoom() >= LABEL_ZOOM;
                for (const { marker, place } of markers.values()) {
                    marker.setLabel(show ? { text: place.name, className: 'map-pin-label', color: '#0d0d25', fontSize: '12px', fontWeight: '600' } : null);
                }
            },

            refreshList() {
                const view = map.getBounds();
                if (!view) return;
                const inView = this.places.filter((place) => view.contains({ lat: place.lat, lng: place.lng }));
                this.visible = here
                    ? inView.map((place) => ({ ...place, km: distanceKm(here, place) })).sort((a, b) => a.km - b.km)
                    : inView.sort((a, b) => (b.rating ?? 0) - (a.rating ?? 0) || a.name.localeCompare(b.name));
            },

            open(id) {
                const entry = markers.get(id);
                if (!entry) return;
                if (map.getZoom() < LABEL_ZOOM) {
                    map.setZoom(LABEL_ZOOM);
                }
                map.panTo(entry.marker.getPosition());
                infoWindow.setContent(cardHtml(entry.place, here));
                infoWindow.open({ map, anchor: entry.marker });
                this.highlight(entry.marker);
            },

            highlight(marker) {
                activeMarker?.setIcon({ ...activeMarker.getIcon(), url: PIN });
                activeMarker = marker;
                marker?.setIcon({ ...marker.getIcon(), url: PIN_ACTIVE });
            },

            locate() {
                if (!navigator.geolocation) {
                    this.error = 'Your browser can\'t share a location.';
                    return;
                }
                this.locating = true;
                this.error = null;
                navigator.geolocation.getCurrentPosition(
                    ({ coords }) => {
                        here = { lat: coords.latitude, lng: coords.longitude };
                        this.locating = false;
                        this.located = true;
                        userMarker?.setMap(null);
                        userMarker = new google.maps.Marker({
                            position: here,
                            map,
                            title: 'You are here',
                            zIndex: 2000,
                            icon: { url: USER_DOT, scaledSize: new google.maps.Size(22, 22), anchor: new google.maps.Point(11, 11) },
                        });
                        this.applyRadius();
                    },
                    () => {
                        this.locating = false;
                        this.error = 'Location access was denied. You can still explore the map.';
                    },
                    { timeout: 10000 },
                );
            },

            applyRadius() {
                if (!here) return;
                circle?.setMap(null);
                circle = new google.maps.Circle({
                    map,
                    center: here,
                    radius: this.radius * 1000,
                    fillColor: BRAND,
                    fillOpacity: 0.08,
                    strokeColor: BRAND,
                    strokeOpacity: 0.5,
                    strokeWeight: 1.5,
                    clickable: false,
                });
                map.fitBounds(circle.getBounds(), 24);
            },

            showAll() {
                here = null;
                this.located = false;
                userMarker?.setMap(null);
                circle?.setMap(null);
                infoWindow.close();
                this.highlight(null);
                const bounds = new google.maps.LatLngBounds();
                markers.forEach(({ marker }) => bounds.extend(marker.getPosition()));
                if (!bounds.isEmpty()) map.fitBounds(bounds, 48);
            },
        };
    });
}
