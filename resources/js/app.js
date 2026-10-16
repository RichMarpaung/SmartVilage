import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import 'leaflet-draw';
import 'leaflet-draw/dist/leaflet.draw.css';

const parseGeometry = (value) => {
    if (!value) return null;

    try {
        return typeof value === 'string' ? JSON.parse(value) : value;
    } catch {
        return null;
    }
};

const makeBaseMap = (element, options) => {
    const map = L.map(element, { scrollWheelZoom: false });
    if (options.tileUrl) {
        L.tileLayer(options.tileUrl, {
            attribution: options.attribution || '',
            maxZoom: 19,
        }).addTo(map);
    }
    map.setView([options.defaultLatitude, options.defaultLongitude], options.defaultZoom);

    return map;
};

document.addEventListener('alpine:init', () => {
    Alpine.data('leafletAreaMap', (options) => ({
        map: null,
        layers: null,

        init() {
            this.map = makeBaseMap(this.$refs.map, options);
            this.layers = L.featureGroup().addTo(this.map);
            const geometry = parseGeometry(options.geojson);

            if (geometry) {
                L.geoJSON(geometry).eachLayer((layer) => this.layers.addLayer(layer));
                if (this.layers.getLayers().length) this.map.fitBounds(this.layers.getBounds(), { padding: [24, 24], animate: false });
            }

            if (options.editable) {
                this.map.addControl(new L.Control.Draw({
                    position: 'topright',
                    draw: {
                        polygon: { allowIntersection: false, showArea: true },
                        marker: false,
                        circle: false,
                        circlemarker: false,
                        polyline: false,
                        rectangle: false,
                    },
                    edit: { featureGroup: this.layers, remove: true },
                }));

                this.map.on(L.Draw.Event.CREATED, (event) => {
                    this.layers.clearLayers();
                    this.layers.addLayer(event.layer);
                    this.syncGeometry();
                });
                this.map.on(L.Draw.Event.EDITED, () => this.syncGeometry());
                this.map.on(L.Draw.Event.DELETED, () => this.syncGeometry());
            }

            setTimeout(() => this.map?.invalidateSize(), 100);
        },

        destroy() {
            if (this.map) {
                this.map.stop();
                this.map.remove();
                this.map = null;
            }
        },

        syncGeometry() {
            const layer = this.layers.getLayers()[0];
            const geometry = layer ? layer.toGeoJSON().geometry : '';
            this.$wire.set('geometryGeoJson', geometry ? JSON.stringify(geometry) : '');
        },
    }));

    Alpine.data('stuntingMap', (options) => ({
        map: null,
        init() {
            this.map = makeBaseMap(this.$refs.map, options);
            const data = parseGeometry(options.geojson);
            if (data) {
                const layer = L.geoJSON(data, {
                    style: feature => ({ color: feature.properties?.color || '#059669', weight: 2, fillOpacity: 0.15 }),
                    pointToLayer: (feature, latlng) => L.circleMarker(latlng, {
                        radius: 7, color: '#fff', weight: 2,
                        fillColor: feature.properties?.color || '#78716c', fillOpacity: 0.85,
                    }),
                    onEachFeature: (feature, item) => {
                        const popup = document.createElement('div');
                        const title = document.createElement('strong');
                        title.textContent = feature.properties?.label || 'Wilayah pelayanan';
                        const text = document.createElement('p');
                        text.textContent = feature.properties?.summary || '';
                        popup.append(title, text);
                        item.bindPopup(popup);
                    },
                }).addTo(this.map);
                if (layer.getLayers().length) this.map.fitBounds(layer.getBounds(), { padding: [24, 24], maxZoom: 16 });
            }
            setTimeout(() => this.map?.invalidateSize(), 100);
        },
        destroy() { this.map?.remove(); },
    }));

    Alpine.data('taxObjectMap', (options) => ({
        map: null,
        layers: null,
        request: null,
        timer: null,
        message: 'Memuat lokasi objek…',

        init() {
            this.map = makeBaseMap(this.$refs.map, options);
            this.layers = L.geoJSON(null, {
                pointToLayer: (_feature, latlng) => L.circleMarker(latlng, {
                    radius: 7, color: '#fff', weight: 2, fillColor: '#059669', fillOpacity: 0.9,
                }),
                onEachFeature: (feature, layer) => {
                    const popup = document.createElement('div');
                    const title = document.createElement('strong');
                    title.textContent = feature.properties.object_number;
                    const text = document.createElement('p');
                    text.textContent = feature.properties.name;
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'mt-2 font-semibold text-emerald-700';
                    button.textContent = 'Lihat peta bidang terkait';
                    button.addEventListener('click', () => this.$wire.showObjectMap(feature.properties.uid));
                    popup.append(title, text, button);
                    layer.bindPopup(popup);
                },
            }).addTo(this.map);
            this.map.on('moveend', () => {
                this.request?.abort();
                clearTimeout(this.timer);
                this.timer = setTimeout(() => this.loadObjects(), 250);
            });
            this.loadObjects();
            setTimeout(() => this.map?.invalidateSize(), 100);
        },

        async loadObjects() {
            this.request?.abort();
            const request = new AbortController();
            this.request = request;
            const bounds = this.map.getBounds();
            const url = new URL(options.url, window.location.origin);
            Object.entries({ south: bounds.getSouth(), north: bounds.getNorth(), west: bounds.getWest(), east: bounds.getEast() })
                .forEach(([key, value]) => url.searchParams.set(key, Math.max(key === 'south' || key === 'north' ? -90 : -180, Math.min(key === 'south' || key === 'north' ? 90 : 180, value))));
            this.message = 'Memuat lokasi objek…';
            try {
                const response = await fetch(url, { signal: request.signal, headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('Gagal memuat peta');
                const data = await response.json();
                if (request.signal.aborted) return;
                this.layers.clearLayers();
                if (data.mode === 'aggregate') {
                    const total = data.villages.reduce((sum, village) => sum + Number(village.total), 0);
                    this.message = `${total} objek berkoordinat dalam cakupan wilayah. Akun Anda dapat melihat ringkasan wilayah.`;
                } else {
                    this.layers.addData(data);
                    this.message = data.features.length ? `${data.features.length} objek pada area peta${data.features.length === 2000 ? '. Perbesar peta untuk melihat area yang lebih kecil.' : '.'}` : 'Belum ada objek berkoordinat pada area ini. Geser atau perkecil peta.';
                }
            } catch (error) {
                if (error.name !== 'AbortError') {
                    this.layers.clearLayers();
                    this.message = 'Peta objek gagal dimuat. Geser peta untuk mencoba kembali.';
                }
            }
        },

        destroy() {
            clearTimeout(this.timer);
            this.request?.abort();
            this.map?.remove();
        },
    }));

    Alpine.data('leafletCoordinatePicker', (options) => ({
        latitude: options.latitude,
        longitude: options.longitude,
        map: null,
        marker: null,
        syncing: false,

        init() {
            this.map = makeBaseMap(this.$refs.map, options);
            this.updateMarker(false);

            // Use the browser location as a draft marker for a new coordinate.
            // It is only persisted after the user confirms and saves the form.
            if (options.useBrowserLocation && !this.validCoordinate() && navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    ({ coords }) => this.setCoordinate(coords.latitude, coords.longitude),
                    () => {},
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 },
                );
            }

            if (options.editable) {
                this.map.on('click', ({ latlng }) => this.setCoordinate(latlng.lat, latlng.lng));
            }

            this.$watch('latitude', () => this.updateMarker());
            this.$watch('longitude', () => this.updateMarker());
            setTimeout(() => this.map?.invalidateSize(), 100);
        },

        destroy() {
            this.map?.remove();
        },

        validCoordinate() {
            if (this.latitude === '' || this.longitude === '' || this.latitude === null || this.longitude === null || this.latitude === undefined || this.longitude === undefined) {
                return false;
            }

            const latitude = Number(this.latitude);
            const longitude = Number(this.longitude);

            return Number.isFinite(latitude) && Number.isFinite(longitude)
                && latitude >= -90 && latitude <= 90 && longitude >= -180 && longitude <= 180;
        },

        updateMarker(shouldPan = true) {
            if (this.syncing) return;
            if (!this.validCoordinate()) {
                this.marker?.remove();
                this.marker = null;
                return;
            }
            const point = [Number(this.latitude), Number(this.longitude)];

            if (!this.marker) {
                const icon = L.divIcon({
                    className: '',
                    html: '<span class="block h-5 w-5 rounded-full border-[3px] border-white bg-emerald-600 shadow-lg"></span>',
                    iconSize: [20, 20],
                    iconAnchor: [10, 10],
                });
                this.marker = L.marker(point, { draggable: options.editable, icon }).addTo(this.map);
                if (options.editable) {
                    this.marker.on('dragend', () => {
                        const latlng = this.marker.getLatLng();
                        this.setCoordinate(latlng.lat, latlng.lng);
                    });
                }
            } else {
                this.marker.setLatLng(point);
            }

            if (shouldPan) {
                if (options.selectionZoom) this.map.setView(point, Math.max(this.map.getZoom(), options.selectionZoom));
                else this.map.panTo(point);
            } else this.map.setView(point, 16);
        },

        setCoordinate(latitude, longitude) {
            this.syncing = true;
            this.latitude = Number(latitude).toFixed(7);
            this.longitude = Number(longitude).toFixed(7);
            this.marker?.setLatLng([latitude, longitude]);
            this.syncing = false;
            this.updateMarker();
        },
    }));
});
