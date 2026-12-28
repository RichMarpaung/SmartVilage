import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import 'leaflet-draw';
import 'leaflet-draw/dist/leaflet.draw.css';
import jsQR from 'jsqr';

window.L = L;
window.jsQR = jsQR;

// Pertahankan posisi scroll sidebar saat berpindah halaman lewat Livewire.navigate maupun reload biasa
const restoreSidebarScroll = () => {
    try {
        const scroller = document.getElementById('portal-sidebar-scroll');
        const saved = sessionStorage.getItem('sv_sidebar_scroll');
        if (scroller && saved !== null) {
            const top = parseInt(saved, 10) || 0;
            scroller.scrollTop = top;
            requestAnimationFrame(() => {
                scroller.scrollTop = top;
            });
        }
    } catch {
        // Abaikan jika sessionStorage tidak tersedia
    }
};

document.addEventListener('livewire:navigating', () => {
    try {
        const scroller = document.getElementById('portal-sidebar-scroll');
        if (scroller) {
            sessionStorage.setItem('sv_sidebar_scroll', String(scroller.scrollTop));
        }
    } catch {
        // Abaikan
    }
});

document.addEventListener('livewire:navigated', restoreSidebarScroll);
document.addEventListener('DOMContentLoaded', restoreSidebarScroll);

// Leaflet.draw 1.0.4 assigns an undeclared variable in its metric area formatter.
// Keep metric tooltips working when the application bundle runs in strict mode.
const originalReadableArea = L.GeometryUtil.readableArea;
L.GeometryUtil.readableArea = (area, metric, precision = {}) => {
    if (!metric) return originalReadableArea(area, metric, precision);
    const units = typeof metric === 'string' ? [metric] : Array.isArray(metric) ? metric : ['ha', 'm'];
    const unit = area >= 1_000_000 && units.includes('km') ? 'km' : area >= 10_000 && units.includes('ha') ? 'ha' : 'm';
    const value = area / ({ km: 1_000_000, ha: 10_000, m: 1 }[unit]);
    return `${new Intl.NumberFormat('id-ID', { minimumFractionDigits: precision[unit] ?? 2, maximumFractionDigits: precision[unit] ?? 2 }).format(value)} ${unit === 'ha' ? 'ha' : `${unit}²`}`;
};

Object.assign(L.drawLocal.draw.toolbar, {
    actions: { title: 'Batalkan penggambaran', text: 'Batal' },
    finish: { title: 'Selesaikan batas wilayah', text: 'Selesai' },
    undo: { title: 'Hapus titik terakhir', text: 'Hapus titik terakhir' },
});
L.drawLocal.draw.toolbar.buttons.polygon = 'Gambar batas wilayah';
L.drawLocal.draw.handlers.polygon.tooltip = {
    start: 'Klik peta untuk mulai menggambar batas.',
    cont: 'Klik untuk menambahkan titik batas.',
    end: 'Klik titik pertama atau Selesai untuk menutup batas.',
};
L.drawLocal.draw.handlers.polyline.error = 'Garis batas tidak boleh saling bersilangan.';
Object.assign(L.drawLocal.edit.toolbar, {
    actions: {
        save: { title: 'Terapkan perubahan gambar', text: 'Terapkan' },
        cancel: { title: 'Batalkan perubahan gambar', text: 'Batal' },
        clearAll: { title: 'Hapus semua batas pada gambar', text: 'Hapus semua' },
    },
    buttons: {
        edit: 'Ubah titik batas', editDisabled: 'Belum ada batas untuk diubah',
        remove: 'Hapus batas', removeDisabled: 'Belum ada batas untuk dihapus',
    },
});
L.drawLocal.edit.handlers.edit.tooltip = {
    text: 'Geser titik untuk mengubah batas.', subtext: 'Klik Terapkan, lalu Simpan Batas untuk menyimpan.',
};
L.drawLocal.edit.handlers.remove.tooltip.text = 'Klik batas yang ingin dihapus, lalu klik Terapkan.';

const parseGeometry = (value) => {
    if (!value) return null;

    try {
        return typeof value === 'string' ? JSON.parse(value) : value;
    } catch {
        return null;
    }
};

const defaultMatengPresets = [
    { name: 'Topoyo', latitude: -2.0558, longitude: 119.2941, zoom: 15 },
    { name: 'Tobadak', latitude: -2.0864, longitude: 119.3400, zoom: 15 },
    { name: 'Budong-Budong', latitude: -2.1481, longitude: 119.2312, zoom: 14 },
    { name: 'Pangale', latitude: -2.2743, longitude: 119.2891, zoom: 14 },
    { name: 'Karossa', latitude: -1.8392, longitude: 119.4674, zoom: 14 },
    { name: 'Mamuju Tengah (Pusat)', latitude: -2.0864, longitude: 119.3175, zoom: 13 },
];

const addAddressSearchControl = (map, options, onLocationSelected) => {
    const searchControl = L.control({ position: 'topright' });
    searchControl.onAdd = () => {
        const presets = (options.presets && options.presets.length > 0) ? options.presets : defaultMatengPresets;

        const container = L.DomUtil.create('div', 'map-search-control');
        container.style.backgroundColor = 'rgba(255, 255, 255, 0.98)';
        container.style.borderRadius = '0.875rem';
        container.style.boxShadow = '0 10px 25px -5px rgba(0,0,0,0.18), 0 8px 10px -6px rgba(0,0,0,0.1)';
        container.style.border = '1px solid #e2e8f0';
        container.style.overflow = 'hidden';
        container.style.fontFamily = 'inherit';
        container.style.width = '340px';
        container.style.maxWidth = 'calc(100vw - 70px)';
        container.style.margin = '10px';
        container.style.zIndex = '1000';

        // Search Input Bar
        const wrapper = document.createElement('div');
        wrapper.style.display = 'flex';
        wrapper.style.alignItems = 'center';
        wrapper.style.padding = '5px 8px';
        wrapper.style.gap = '6px';
        wrapper.style.backgroundColor = '#ffffff';

        const icon = document.createElement('span');
        icon.innerHTML = '<svg style="width:15px;height:15px;color:#059669;flex-shrink:0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>';
        icon.style.display = 'flex';
        icon.style.alignItems = 'center';

        const input = document.createElement('input');
        input.type = 'text';
        input.placeholder = options.searchPlaceholder || 'Cari alamat, dusun, jalan di Mamuju Tengah...';
        input.title = options.defaultAddress ? `Fokus: ${options.defaultAddress}` : 'Cari alamat';
        input.style.border = 'none';
        input.style.outline = 'none';
        input.style.fontSize = '12px';
        input.style.padding = '4px 6px';
        input.style.flex = '1';
        input.style.minWidth = '0';
        input.style.background = 'transparent';
        input.style.color = '#0f172a';

        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = 'Cari';
        button.style.border = 'none';
        button.style.backgroundColor = '#059669';
        button.style.color = '#fff';
        button.style.fontSize = '11px';
        button.style.fontWeight = '700';
        button.style.padding = '5px 10px';
        button.style.borderRadius = '0.5rem';
        button.style.cursor = 'pointer';
        button.style.flexShrink = '0';

        // GPS Button
        let gpsBtn = null;
        if (navigator.geolocation) {
            gpsBtn = document.createElement('button');
            gpsBtn.type = 'button';
            gpsBtn.title = 'Gunakan lokasi GPS perangkat saya';
            gpsBtn.innerHTML = '<svg style="width:13px;height:13px;color:#047857;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m12 2 0 4"/><path d="m12 18 0 4"/><path d="m2 12 4 0"/><path d="m18 12 4 0"/></svg>';
            gpsBtn.style.border = '1px solid #cbd5e1';
            gpsBtn.style.backgroundColor = '#f8fafc';
            gpsBtn.style.padding = '4px 6px';
            gpsBtn.style.borderRadius = '0.5rem';
            gpsBtn.style.cursor = 'pointer';
            gpsBtn.style.display = 'flex';
            gpsBtn.style.alignItems = 'center';
            gpsBtn.style.justifyContent = 'center';
            gpsBtn.style.flexShrink = '0';

            gpsBtn.addEventListener('click', () => {
                gpsBtn.disabled = true;
                gpsBtn.style.opacity = '0.5';
                navigator.geolocation.getCurrentPosition(
                    ({ coords }) => {
                        gpsBtn.disabled = false;
                        gpsBtn.style.opacity = '1';
                        map.flyTo([coords.latitude, coords.longitude], 16, { animate: true });
                        if (typeof onLocationSelected === 'function') {
                            onLocationSelected(coords.latitude, coords.longitude, 'Lokasi GPS Perangkat');
                        }
                    },
                    () => {
                        gpsBtn.disabled = false;
                        gpsBtn.style.opacity = '1';
                        alert('GPS perangkat tidak dapat diakses atau izin lokasi belum diberikan.');
                    },
                    { enableHighAccuracy: true, timeout: 8000 }
                );
            });
        }

        // Quick Preset Chips Bar (Kecamatan di Mamuju Tengah)
        const chipsBar = document.createElement('div');
        chipsBar.style.display = 'flex';
        chipsBar.style.flexWrap = 'wrap';
        chipsBar.style.alignItems = 'center';
        chipsBar.style.gap = '3px';
        chipsBar.style.padding = '4px 8px 6px';
        chipsBar.style.backgroundColor = '#f8fafc';
        chipsBar.style.borderTop = '1px solid #f1f5f9';

        const label = document.createElement('span');
        label.textContent = 'Fokus:';
        label.style.fontSize = '9px';
        label.style.fontWeight = '700';
        label.style.color = '#94a3b8';
        label.style.textTransform = 'uppercase';
        label.style.letterSpacing = '0.05em';
        label.style.marginRight = '2px';
        chipsBar.appendChild(label);

        presets.forEach((preset) => {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.textContent = preset.name;
            chip.style.border = '1px solid #e2e8f0';
            chip.style.borderRadius = '9999px';
            chip.style.padding = '2px 7px';
            chip.style.fontSize = '10px';
            chip.style.fontWeight = '600';
            chip.style.backgroundColor = '#ffffff';
            chip.style.color = '#334155';
            chip.style.cursor = 'pointer';
            chip.style.whiteSpace = 'nowrap';
            chip.style.transition = 'all 0.15s ease';

            chip.addEventListener('mouseenter', () => {
                chip.style.backgroundColor = '#ecfdf5';
                chip.style.borderColor = '#6ee7b7';
                chip.style.color = '#047857';
            });
            chip.addEventListener('mouseleave', () => {
                chip.style.backgroundColor = '#ffffff';
                chip.style.borderColor = '#e2e8f0';
                chip.style.color = '#334155';
            });
            chip.addEventListener('click', () => {
                map.flyTo([preset.latitude, preset.longitude], preset.zoom || 15, { animate: true, duration: 1.2 });
                input.value = preset.name;
            });
            chipsBar.appendChild(chip);
        });

        // Search Results Dropdown
        const results = document.createElement('div');
        results.style.display = 'none';
        results.style.maxHeight = '200px';
        results.style.overflowY = 'auto';
        results.style.backgroundColor = '#ffffff';
        results.style.borderTop = '1px solid #f1f5f9';

        const performSearch = async () => {
            const rawQuery = input.value.trim();
            if (!rawQuery) return;
            button.disabled = true;
            button.textContent = '...';
            results.innerHTML = '';
            results.style.display = 'block';

            const queries = [];
            const lowerQuery = rawQuery.toLowerCase();
            if (!lowerQuery.includes('mamuju tengah')) {
                queries.push(`${rawQuery}, Mamuju Tengah, Sulawesi Barat`);
            }
            if (options.defaultAddress && !lowerQuery.includes(options.defaultAddress.toLowerCase())) {
                queries.push(`${rawQuery}, ${options.defaultAddress}`);
            }
            if (!lowerQuery.includes('sulawesi barat')) {
                queries.push(`${rawQuery}, Sulawesi Barat`);
            }
            queries.push(rawQuery);

            let data = null;
            for (const q of queries) {
                try {
                    const url = `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(q)}&addressdetails=1&limit=5&countrycodes=id`;
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    const json = await response.json();
                    if (Array.isArray(json) && json.length > 0) {
                        data = json;
                        break;
                    }
                } catch {
                    // Try next fallback query
                }
            }

            try {
                if (!data || data.length === 0) {
                    const empty = document.createElement('div');
                    empty.style.padding = '8px 10px';
                    empty.style.fontSize = '11px';
                    empty.style.color = '#64748b';
                    empty.textContent = 'Lokasi tidak ditemukan. Coba gunakan nama jalan/desa lain atau klik tombol wilayah di atas.';
                    results.appendChild(empty);
                } else {
                    data.forEach((item) => {
                        const row = document.createElement('div');
                        row.style.padding = '7px 10px';
                        row.style.fontSize = '11px';
                        row.style.color = '#1e293b';
                        row.style.cursor = 'pointer';
                        row.style.borderBottom = '1px solid #f1f5f9';
                        row.style.lineHeight = '1.3';
                        row.innerHTML = `<div style="font-weight:700;color:#0f172a;">${item.name || item.display_name.split(',')[0]}</div><div style="font-size:10px;color:#64748b;margin-top:2px;">${item.display_name}</div>`;

                        row.addEventListener('mouseenter', () => { row.style.backgroundColor = '#ecfdf5'; });
                        row.addEventListener('mouseleave', () => { row.style.backgroundColor = '#ffffff'; });
                        row.addEventListener('click', () => {
                            const lat = parseFloat(item.lat);
                            const lon = parseFloat(item.lon);
                            map.flyTo([lat, lon], 16, { animate: true, duration: 1 });
                            if (typeof onLocationSelected === 'function') {
                                onLocationSelected(lat, lon, item.display_name);
                            }
                            results.style.display = 'none';
                            input.value = item.name || item.display_name.split(',')[0];
                        });
                        results.appendChild(row);
                    });
                }
            } catch (err) {
                const errRow = document.createElement('div');
                errRow.style.padding = '8px 10px';
                errRow.style.fontSize = '11px';
                errRow.style.color = '#e11d48';
                errRow.textContent = 'Gagal memproses pencarian lokasi. Periksa koneksi internet.';
                results.appendChild(errRow);
            } finally {
                button.disabled = false;
                button.textContent = 'Cari';
            }
        };

        button.addEventListener('click', performSearch);
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                performSearch();
            }
        });

        wrapper.append(icon, input);
        if (gpsBtn) wrapper.append(gpsBtn);
        wrapper.append(button);

        container.append(wrapper, chipsBar, results);

        L.DomEvent.disableClickPropagation(container);
        L.DomEvent.disableScrollPropagation(container);
        container.addEventListener('keydown', (e) => e.stopPropagation());

        return container;
    };
    searchControl.addTo(map);
    return searchControl;
};

const makeBaseMap = (element, options, onLocationSelected) => {
    const map = L.map(element, { scrollWheelZoom: false, zoomControl: false });
    L.control.zoom({ zoomInTitle: 'Perbesar peta', zoomOutTitle: 'Perkecil peta' }).addTo(map);
    if (options.tileUrl) {
        const tiles = L.tileLayer(options.tileUrl, {
            attribution: options.attribution || '',
            maxZoom: 19,
            subdomains: 'abcd',
            // Send only the origin to external map providers, never private page URLs.
            referrerPolicy: 'strict-origin-when-cross-origin',
        });
        const status = L.control({ position: 'bottomleft' });
        status.onAdd = () => {
            const panel = L.DomUtil.create('div', 'map-tile-status');
            panel.hidden = true;
            panel.setAttribute('role', 'status');
            const message = document.createElement('p');
            message.textContent = 'Peta dasar belum dapat dimuat. Periksa koneksi Anda atau coba lagi.';
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.textContent = 'Coba muat peta lagi';
            retry.addEventListener('click', () => tiles.redraw());
            panel.append(message, retry);
            L.DomEvent.disableClickPropagation(panel);
            L.DomEvent.disableScrollPropagation(panel);
            return panel;
        };
        status.addTo(map);
        let failed = false;
        tiles.on('loading', () => { failed = false; });
        tiles.on('tileerror', () => { failed = true; status.getContainer().hidden = false; });
        tiles.on('load', () => { status.getContainer().hidden = !failed; });
        tiles.addTo(map);
    }
    map.setView([options.defaultLatitude, options.defaultLongitude], options.defaultZoom);

    if (options.searchable !== false) {
        addAddressSearchControl(map, options, onLocationSelected);
    }

    return map;
};

window.villageUnifiedGisComponent = (config = {}) => {
    // Simpan seluruh objek Leaflet di closure non-reaktif agar TIDAK terbungkus Proxy Alpine 3
    // (mencegah bug marker L.marker freeze / tidak mengikuti koordinat saat zoom in / zoom out).
    const lf = {
        map: null,
        tileLayer: null,
        staticLayers: {},
        clusterLayers: {},
        pointDatasets: {},
    };

    const LAYER_META = {
        tax: {
            color: '#2563eb',
            halo: 'rgba(37, 99, 235, 0.24)',
            label: 'Objek Pajak PBB-P2',
            size: 26,
            svg: '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8"/><path d="M8 11h8"/><path d="M8 15h5"/>',
        },
        umkm: {
            color: '#f59e0b',
            halo: 'rgba(245, 158, 11, 0.26)',
            label: 'UMKM Desa',
            size: 28,
            badgeClass: 'bg-amber-100 text-amber-900',
            svg: '<path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/>',
        },
        agriculture: {
            color: '#16a34a',
            halo: 'rgba(22, 163, 74, 0.24)',
            label: 'Pertanian',
            size: 28,
            badgeClass: 'bg-green-100 text-green-800',
            svg: '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>',
        },
        fishery: {
            color: '#0891b2',
            halo: 'rgba(8, 145, 178, 0.24)',
            label: 'Perikanan',
            size: 28,
            badgeClass: 'bg-cyan-100 text-cyan-900',
            svg: '<path d="M6.5 12c.94-3.46 4.94-6 8.5-6 3.56 0 6.06 2.54 7 6-.94 3.47-3.44 6-7 6s-7.56-2.53-8.5-6Z"/><path d="M18 12v.5"/><path d="M16 17.93a9.77 9.77 0 0 1 0-11.86"/><path d="M7 10.67C5 8 3 8 2 9c1 2 1 4 0 6 1 1 3 1 5-1.67"/>',
        },
        tourism: {
            color: '#9333ea',
            halo: 'rgba(147, 51, 234, 0.24)',
            label: 'Pariwisata Desa',
            size: 28,
            badgeClass: 'bg-purple-100 text-purple-800',
            svg: '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        },
        health: {
            color: '#db2777',
            halo: 'rgba(219, 39, 119, 0.24)',
            label: 'Faskes & Posyandu',
            size: 30,
            svg: '<path d="M11 2a2 2 0 0 0-2 2v5H4a2 2 0 0 0-2 2v2c0 1.1.9 2 2 2h5v5c0 1.1.9 2 2 2h2a2 2 0 0 0 2-2v-5h5a2 2 0 0 0 2-2v-2a2 2 0 0 0-2-2h-5V4a2 2 0 0 0-2-2h-2z"/>',
        },
        complaints: {
            color: '#e11d48',
            halo: 'rgba(225, 29, 72, 0.26)',
            label: 'Pengaduan Warga',
            size: 28,
            svg: '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        },
        families: {
            color: '#0d9488',
            halo: 'rgba(13, 148, 136, 0.24)',
            label: 'Rumah KK',
            size: 28,
            svg: '<path d="m3 10 9-7 9 7"/><path d="M5 9v11h14V9"/><path d="M9 20v-6h6v6"/>',
        },
        facilities: {
            color: '#047857',
            halo: 'rgba(4, 120, 87, 0.24)',
            label: 'Kantor Desa & Fasum',
            size: 32,
            svg: '<path d="M3 21h18"/><path d="M3 10h18"/><path d="m12 3 9 5H3l9-5Z"/><path d="M5 10v11"/><path d="M9 10v11"/><path d="M15 10v11"/><path d="M19 10v11"/>',
        },
    };

    return {
    layersData: config.layersData || {},
    mapOptions: config.mapOptions || {},
    basemap: config.basemap || 'osm',
    activeLayers: {
        boundaries: true,
        neighborhoods: true,
        parcels: true,
        tax: true,
        umkm: true,
        agriculture: true,
        fishery: true,
        tourism: true,
        health: true,
        complaints: true,
        families: false,
        facilities: true,
        ...(config.activeLayers || {})
    },

    init() {
        this.$nextTick(() => {
            this.initMap();
        });

        this.$watch('basemap', (value) => {
            this.updateTileLayer(value);
        });

        this.$watch('layersData', (data) => {
            this.layersData = data;
            this.refreshLayers();
        });
    },

    toggleLayer(name, visible) {
        if (typeof visible === 'boolean') {
            this.activeLayers[name] = visible;
        } else {
            this.activeLayers[name] = !this.activeLayers[name];
        }

        if (!lf.map) return;

        // Static / polygon layers (boundaries, neighborhoods, parcels, economy polygons)
        const staticLayer = lf.staticLayers[name];
        if (staticLayer) {
            if (this.activeLayers[name]) {
                if (!lf.map.hasLayer(staticLayer)) {
                    lf.map.addLayer(staticLayer);
                }
            } else if (lf.map.hasLayer(staticLayer)) {
                lf.map.removeLayer(staticLayer);
            }
        }

        // Clustered point layers
        if (LAYER_META[name]) {
            if (this.activeLayers[name]) {
                this.renderClusteredLayer(name);
            } else if (lf.clusterLayers[name] && lf.map.hasLayer(lf.clusterLayers[name])) {
                lf.map.removeLayer(lf.clusterLayers[name]);
                lf.clusterLayers[name] = null;
            }
        }
    },

    initMap() {
        const container = this.$refs.mapContainer;
        if (!container) return;

        if (lf.map) {
            try { lf.map.remove(); } catch (e) {}
            lf.map = null;
        }

        const lat = Number(this.mapOptions?.defaultLatitude) || -2.0308;
        const lon = Number(this.mapOptions?.defaultLongitude) || 119.2882;
        const zoom = Number(this.mapOptions?.defaultZoom) || 13;

        lf.map = L.map(container, {
            center: [lat, lon],
            zoom: zoom,
            scrollWheelZoom: true,
            zoomControl: false
        });

        L.control.zoom({ position: 'topleft', zoomInTitle: 'Perbesar', zoomOutTitle: 'Perkecil' }).addTo(lf.map);

        lf.map.on('zoomend', () => {
            this.renderAllClusters();
        });

        this.updateTileLayer(this.basemap);
        this.refreshLayers();

        setTimeout(() => lf.map?.invalidateSize(), 150);
        setTimeout(() => lf.map?.invalidateSize(), 400);
    },

    updateTileLayer(type) {
        if (!lf.map) return;
        if (lf.tileLayer) {
            try { lf.map.removeLayer(lf.tileLayer); } catch (e) {}
            lf.tileLayer = null;
        }

        let url = this.mapOptions?.tileUrl || 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
        let attrib = this.mapOptions?.attribution || '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';
        let options = {
            maxZoom: 19,
            attribution: attrib,
            referrerPolicy: 'strict-origin-when-cross-origin'
        };

        if (type === 'satellite') {
            url = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';
            attrib = 'Tiles &copy; Esri &mdash; Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community';
            options = { maxZoom: 19, attribution: attrib };
        } else if (type === 'topo') {
            url = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}';
            attrib = 'Tiles &copy; Esri &mdash; Esri, DeLorme, NAVTEQ, TomTom, Intermap, iPC, USGS, FAO, NPS, NRCAN, GeoBase, Kadaster NL, Ordnance Survey, METI, Phelan, MapmyIndia, &copy; OpenStreetMap contributors, and the GIS User Community';
            options = { maxZoom: 19, attribution: attrib };
        }

        const tileLayer = L.tileLayer(url, options);

        if (type === 'osm') {
            let hasFallback = false;
            tileLayer.on('tileerror', () => {
                if (!hasFallback && lf.map) {
                    hasFallback = true;
                    try { lf.map.removeLayer(tileLayer); } catch (e) {}
                    lf.tileLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
                        maxZoom: 19,
                        attribution: 'Tiles &copy; Esri',
                        referrerPolicy: 'strict-origin-when-cross-origin'
                    }).addTo(lf.map);
                }
            });
        }

        lf.tileLayer = tileLayer.addTo(lf.map);
    },

    setBasemap(type) {
        this.basemap = type;
        this.updateTileLayer(type);
    },

    flyTo(lat, lon, zoom = 14) {
        if (lf.map) {
            lf.map.flyTo([lat, lon], zoom, { animate: true, duration: 1.2 });
        }
    },

    fitAll() {
        const allBounds = L.latLngBounds([]);
        let hasAny = false;

        Object.entries(lf.staticLayers).forEach(([key, layer]) => {
            if (this.activeLayers[key] && layer && typeof layer.getBounds === 'function') {
                try {
                    const b = layer.getBounds();
                    if (b && b.isValid && b.isValid()) {
                        allBounds.extend(b);
                        hasAny = true;
                    }
                } catch (e) {}
            }
        });

        Object.entries(lf.pointDatasets).forEach(([key, items]) => {
            if (this.activeLayers[key] && Array.isArray(items) && items.length > 0) {
                items.forEach((pt) => {
                    allBounds.extend([pt.lat, pt.lon]);
                    hasAny = true;
                });
            }
        });

        if (hasAny && lf.map) {
            lf.map.fitBounds(allBounds, { padding: [40, 40], animate: true });
        } else if (lf.map) {
            const lat = Number(this.mapOptions?.defaultLatitude) || -2.0308;
            const lon = Number(this.mapOptions?.defaultLongitude) || 119.2882;
            const zoom = Number(this.mapOptions?.defaultZoom) || 13;
            lf.map.setView([lat, lon], zoom, { animate: true });
        }
    },

    makeMapIcon(bg, svgInner, size = 28, pulse = false) {
        const iconSize = Math.round(size * 0.52);
        const pulseRing = pulse
            ? `<span style="position:absolute;inset:-4px;border-radius:9999px;border:2px solid ${bg};opacity:0.65;animation:ping 1.5s cubic-bezier(0,0,0.2,1) infinite;"></span>`
            : '';
        return L.divIcon({
            className: 'village-map-pin-icon',
            iconSize: [size, size],
            iconAnchor: [size / 2, size / 2],
            popupAnchor: [0, -(size / 2)],
            tooltipAnchor: [0, -(size / 2)],
            html: `<div style="position:relative;width:${size}px;height:${size}px;border-radius:9999px;background:${bg};border:2.5px solid #ffffff;box-shadow:0 3px 8px rgba(15,23,42,0.32);display:flex;align-items:center;justify-content:center;color:#ffffff;">${pulseRing}<svg width="${iconSize}" height="${iconSize}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">${svgInner}</svg></div>`
        });
    },

    makeClusterIcon(meta, count, hasPulse = false) {
        const size = count >= 50 ? 44 : (count >= 10 ? 40 : 36);
        const iconPx = 13;
        const pulseRing = hasPulse
            ? `<span style="position:absolute;inset:-5px;border-radius:9999px;border:2px solid ${meta.color};opacity:0.65;animation:ping 1.5s cubic-bezier(0,0,0.2,1) infinite;"></span>`
            : '';
        return L.divIcon({
            className: 'village-map-cluster-icon',
            iconSize: [size, size],
            iconAnchor: [size / 2, size / 2],
            tooltipAnchor: [0, -(size / 2)],
            html: `<div style="position:relative;width:${size}px;height:${size}px;border-radius:9999px;background:${meta.color};border:2.5px solid #ffffff;box-shadow:0 0 0 6px ${meta.halo},0 4px 10px rgba(15,23,42,0.28);display:flex;align-items:center;justify-content:center;gap:2px;color:#ffffff;font-family:system-ui,sans-serif;cursor:pointer;">${pulseRing}<svg width="${iconPx}" height="${iconPx}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;opacity:0.95;">${meta.svg}</svg><span style="font-size:11px;font-weight:800;line-height:1;">${count}</span></div>`
        });
    },

    renderAllClusters() {
        if (!lf.map) return;
        Object.keys(LAYER_META).forEach((key) => {
            if (this.activeLayers[key]) {
                this.renderClusteredLayer(key);
            } else if (lf.clusterLayers[key] && lf.map.hasLayer(lf.clusterLayers[key])) {
                lf.map.removeLayer(lf.clusterLayers[key]);
                lf.clusterLayers[key] = null;
            }
        });
    },

    renderClusteredLayer(key) {
        if (!lf.map) return;

        if (lf.clusterLayers[key] && lf.map.hasLayer(lf.clusterLayers[key])) {
            try { lf.map.removeLayer(lf.clusterLayers[key]); } catch (e) {}
        }
        lf.clusterLayers[key] = null;

        const items = lf.pointDatasets[key] || [];
        if (items.length === 0 || !this.activeLayers[key]) return;

        const meta = LAYER_META[key];
        const zoom = lf.map.getZoom();
        const maxClusterZoom = 17; // Pada zoom >= 18 semua titik ditampilkan terpisah detail
        const clusterRadiusPx = zoom <= 13 ? 52 : (zoom <= 15 ? 46 : 38);
        const group = L.featureGroup();

        if (zoom <= maxClusterZoom && items.length > 1) {
            const clusters = [];

            items.forEach((item) => {
                const pt = lf.map.latLngToLayerPoint([item.lat, item.lon]);
                let matched = null;

                for (let i = 0; i < clusters.length; i++) {
                    const c = clusters[i];
                    const dx = c.px - pt.x;
                    const dy = c.py - pt.y;
                    if ((dx * dx + dy * dy) <= (clusterRadiusPx * clusterRadiusPx)) {
                        matched = c;
                        break;
                    }
                }

                if (matched) {
                    const n = matched.items.length;
                    matched.lat = ((matched.lat * n) + item.lat) / (n + 1);
                    matched.lon = ((matched.lon * n) + item.lon) / (n + 1);
                    matched.px = ((matched.px * n) + pt.x) / (n + 1);
                    matched.py = ((matched.py * n) + pt.y) / (n + 1);
                    matched.items.push(item);
                } else {
                    clusters.push({
                        lat: item.lat,
                        lon: item.lon,
                        px: pt.x,
                        py: pt.y,
                        items: [item],
                    });
                }
            });

            clusters.forEach((cluster) => {
                if (cluster.items.length === 1) {
                    const it = cluster.items[0];
                    const marker = L.marker([it.lat, it.lon], {
                        icon: this.makeMapIcon(meta.color, meta.svg, it.size || meta.size, !!it.pulse)
                    });
                    if (it.tooltip) marker.bindTooltip(it.tooltip, { direction: 'top', opacity: 0.95 });
                    if (it.popup) marker.bindPopup(it.popup);
                    group.addLayer(marker);
                } else {
                    const hasPulse = cluster.items.some((i) => !!i.pulse);
                    const clusterMarker = L.marker([cluster.lat, cluster.lon], {
                        icon: this.makeClusterIcon(meta, cluster.items.length, hasPulse)
                    });

                    const previewNames = cluster.items
                        .slice(0, 3)
                        .map((i) => i.shortLabel)
                        .filter(Boolean)
                        .join(', ');
                    const moreCount = cluster.items.length > 3 ? ` +${cluster.items.length - 3} lainnya` : '';

                    clusterMarker.bindTooltip(
                        `<strong>${cluster.items.length} ${meta.label}</strong>`
                        + (previewNames ? `<br><span style="font-size:0.68rem;opacity:0.9;">${previewNames}${moreCount}</span>` : '')
                        + `<br><span style="font-size:0.62rem;opacity:0.75;">Klik untuk perbesar &amp; lihat sebaran detail</span>`,
                        { direction: 'top', opacity: 0.96 }
                    );

                    clusterMarker.on('click', () => {
                        const bounds = L.latLngBounds(cluster.items.map((i) => [i.lat, i.lon]));
                        const ne = bounds.getNorthEast();
                        const sw = bounds.getSouthWest();
                        const isSameSpot = ne.distanceTo(sw) < 12;
                        if (isSameSpot) {
                            lf.map.setView([cluster.lat, cluster.lon], 18, { animate: true });
                        } else {
                            lf.map.fitBounds(bounds, { padding: [70, 70], maxZoom: 18, animate: true });
                        }
                    });

                    group.addLayer(clusterMarker);
                }
            });
        } else {
            // Zoom detail (>= 18): pisahkan titik yang kebetulan memiliki koordinat sangat berimpit (spiderfy ring halus)
            const coordBuckets = new Map();
            items.forEach((item) => {
                const bucketKey = `${item.lat.toFixed(5)},${item.lon.toFixed(5)}`;
                if (!coordBuckets.has(bucketKey)) coordBuckets.set(bucketKey, []);
                coordBuckets.get(bucketKey).push(item);
            });

            coordBuckets.forEach((bucket) => {
                bucket.forEach((it, idx) => {
                    let renderLatLng = [it.lat, it.lon];
                    if (bucket.length > 1) {
                        const centerPt = lf.map.latLngToLayerPoint([it.lat, it.lon]);
                        const angle = (2 * Math.PI * idx) / bucket.length;
                        const radius = Math.min(28, 16 + bucket.length * 2);
                        const offsetPt = L.point(
                            centerPt.x + Math.cos(angle) * radius,
                            centerPt.y + Math.sin(angle) * radius
                        );
                        const ll = lf.map.layerPointToLatLng(offsetPt);
                        renderLatLng = [ll.lat, ll.lng];
                    }

                    const marker = L.marker(renderLatLng, {
                        icon: this.makeMapIcon(meta.color, meta.svg, it.size || meta.size, !!it.pulse)
                    });
                    if (it.tooltip) marker.bindTooltip(it.tooltip, { direction: 'top', opacity: 0.95 });
                    if (it.popup) marker.bindPopup(it.popup);
                    group.addLayer(marker);
                });
            });
        }

        lf.clusterLayers[key] = group;
        group.addTo(lf.map);
    },

    refreshLayers() {
        if (!lf.map) return;

        Object.values(lf.staticLayers).forEach((layer) => {
            if (layer && lf.map.hasLayer(layer)) {
                try { lf.map.removeLayer(layer); } catch (e) {}
            }
        });
        Object.values(lf.clusterLayers).forEach((layer) => {
            if (layer && lf.map.hasLayer(layer)) {
                try { lf.map.removeLayer(layer); } catch (e) {}
            }
        });
        lf.staticLayers = {};
        lf.clusterLayers = {};
        lf.pointDatasets = {
            tax: [],
            umkm: [],
            agriculture: [],
            fishery: [],
            tourism: [],
            health: [],
            complaints: [],
            families: [],
            facilities: [],
        };

        // 1. Boundaries Layer
        if (this.layersData.boundaries && this.layersData.boundaries.length > 0) {
            const group = L.geoJSON(this.layersData.boundaries, {
                style: (feature) => ({
                    color: feature?.properties?.color || '#9333ea',
                    weight: feature?.properties?.weight ?? 2,
                    fillColor: feature?.properties?.fillColor || '#c084fc',
                    fillOpacity: feature?.properties?.fillOpacity ?? 0.12,
                    dashArray: feature?.properties?.dashArray || null
                }),
                onEachFeature: (feature, layer) => {
                    const p = feature?.properties || {};
                    let badgeText = p.type || 'Batas Wilayah';
                    if (badgeText === 'HAMLET') badgeText = 'Batas Dusun';
                    else if (badgeText === 'DESA' || badgeText === 'VILLAGE') badgeText = 'Batas Desa';
                    else if (badgeText === 'COMMUNITY_UNIT' || badgeText === 'COMMUNITY') badgeText = 'Batas RW';
                    else if (badgeText === 'NEIGHBORHOOD_UNIT' || badgeText === 'NEIGHBORHOOD') badgeText = 'Batas RT';

                    const badgeStyle = (p.badgeBg && p.badgeText)
                        ? `background-color: ${p.badgeBg}; color: ${p.badgeText};`
                        : `background-color: #f3e8ff; color: #6b21a8;`;

                    if (p.name) {
                        layer.bindTooltip(`<strong>${p.name}</strong><br><span style="font-size:0.65rem;opacity:0.8;">${badgeText}</span>`, {
                            sticky: true,
                            direction: 'auto',
                            opacity: 0.95
                        });
                    }

                    layer.bindPopup(`
                        <div class="p-2 text-xs">
                            <span class="inline-block rounded px-2 py-0.5 text-[0.65rem] font-bold" style="${badgeStyle}">${badgeText}</span>
                            <p class="mt-1 font-bold text-stone-900 text-sm">${p.name || ''}</p>
                            ${p.code ? `<p class="text-stone-500">Kode: ${p.code}</p>` : ''}
                            ${p.district ? `<p class="text-stone-500">Kecamatan: ${p.district}</p>` : ''}
                        </div>
                    `);
                }
            });
            lf.staticLayers.boundaries = group;
            if (this.activeLayers.boundaries) {
                group.addTo(lf.map);
            }
        }

        // 1b. Neighborhoods Layer (Batas RT & RW)
        if (this.layersData.neighborhoods && this.layersData.neighborhoods.length > 0) {
            const group = L.geoJSON(this.layersData.neighborhoods, {
                style: (feature) => ({
                    color: feature?.properties?.color || '#0f172a',
                    weight: feature?.properties?.weight ?? 2,
                    fillColor: feature?.properties?.fillColor || '#ffffff',
                    fillOpacity: feature?.properties?.fillOpacity ?? 0.08,
                    dashArray: feature?.properties?.dashArray || '4, 4'
                }),
                onEachFeature: (feature, layer) => {
                    const p = feature?.properties || {};
                    const badgeStyle = (p.badgeBg && p.badgeText)
                        ? `background-color: ${p.badgeBg}; color: ${p.badgeText};`
                        : `background-color: #dcfce7; color: #166534;`;

                    if (p.short_label) {
                        layer.bindTooltip(`<div class="leaflet-rt-badge">${p.short_label}</div>`, {
                            permanent: true,
                            direction: 'center',
                            className: 'leaflet-rt-tooltip'
                        });
                    }

                    layer.bindPopup(`
                        <div class="p-2 text-xs">
                            <span class="inline-block rounded px-2 py-0.5 text-[0.65rem] font-bold" style="${badgeStyle}">${p.type || 'Batas RT'}</span>
                            <p class="mt-1 font-bold text-stone-900 text-sm">${p.name || ''}</p>
                            <p class="text-stone-500 text-xs mt-0.5">${p.parent_desc || ''}</p>
                        </div>
                    `);
                }
            });
            lf.staticLayers.neighborhoods = group;
            if (this.activeLayers.neighborhoods) {
                group.addTo(lf.map);
            }
        }

        // 2. Parcels Layer
        if (this.layersData.parcels && this.layersData.parcels.length > 0) {
            const group = L.geoJSON(this.layersData.parcels, {
                style: (feature) => ({
                    color: feature?.properties?.color || '#059669',
                    weight: feature?.properties?.weight || 2,
                    fillColor: feature?.properties?.fillColor || '#10b981',
                    fillOpacity: feature?.properties?.fillOpacity || 0.28
                }),
                onEachFeature: (feature, layer) => {
                    const p = feature?.properties || {};
                    const badge = p.is_disputed
                        ? '<span class="inline-block rounded px-1.5 py-0.5 text-[0.65rem] font-bold bg-rose-100 text-rose-800">SENGKETA</span>'
                        : '<span class="inline-block rounded px-1.5 py-0.5 text-[0.65rem] font-bold bg-emerald-100 text-emerald-800">SERTIFIKAT</span>';
                    layer.bindPopup(`
                        <div class="p-2 text-xs">
                            <div class="flex items-center gap-1.5">${badge} <strong class="text-stone-900">No. ${p.parcel_number || '-'}</strong></div>
                            <p class="mt-1 text-stone-600">Pemilik: <strong>${p.owner_name || '-'}</strong></p>
                            <p class="text-stone-600">Luas: <strong>${p.area_sqm || '-'}</strong></p>
                        </div>
                    `);
                }
            });
            lf.staticLayers.parcels = group;
            if (this.activeLayers.parcels) {
                group.addTo(lf.map);
            }
        }

        // 3. Tax Layer (Clustered Points)
        if (this.layersData.tax && this.layersData.tax.length > 0) {
            this.layersData.tax.forEach((feat) => {
                if (!feat?.geometry?.coordinates) return;
                const [lon, lat] = feat.geometry.coordinates;
                if (!Number.isFinite(Number(lat)) || !Number.isFinite(Number(lon))) return;
                const p = feat.properties || {};
                lf.pointDatasets.tax.push({
                    lat: Number(lat),
                    lon: Number(lon),
                    shortLabel: p.name || p.nop || 'Objek Pajak',
                    tooltip: p.name ? `<strong>${p.name}</strong><br><span style="font-size:0.65rem;opacity:0.85;">Objek Pajak PBB-P2</span>` : null,
                    popup: `
                        <div class="p-2 text-xs">
                            <span class="inline-block rounded px-1.5 py-0.5 text-[0.65rem] font-bold ${p.is_paid ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">PBB-P2</span>
                            <p class="mt-1 font-bold text-stone-900">${p.name || ''}</p>
                            <p class="text-stone-500">NOP: ${p.nop || '-'}</p>
                            <p class="text-stone-600">Wajib Pajak: ${p.owner || '-'}</p>
                        </div>
                    `,
                });
            });
        }

        // 4. Separate Economy Layers: UMKM, Pertanian, Perikanan, Pariwisata
        const escapeHtml = (value) => String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');

        ['umkm', 'agriculture', 'fishery', 'tourism'].forEach((layerKey) => {
            const features = this.layersData[layerKey];
            if (!Array.isArray(features) || features.length === 0) return;

            const meta = LAYER_META[layerKey];
            const badgeClass = meta?.badgeClass || 'bg-amber-100 text-amber-900';
            const polyFeatures = [];

            features.forEach((feat) => {
                if (!feat?.geometry) return;
                if (feat.geometry.type === 'Point' && Array.isArray(feat.geometry.coordinates)) {
                    const [lon, lat] = feat.geometry.coordinates;
                    if (!Number.isFinite(Number(lat)) || !Number.isFinite(Number(lon))) return;
                    const p = feat.properties || {};
                    const safeTitle = escapeHtml(p.title || meta.label);
                    const safeType = escapeHtml(p.type || meta.label);
                    const safeSubtitle = escapeHtml(p.subtitle || '');
                    const safeTagline = p.tagline ? `<p class="mt-0.5 text-[0.7rem] italic text-stone-500">${escapeHtml(p.tagline)}</p>` : '';
                    const waLink = (typeof p.whatsapp === 'string' && p.whatsapp.startsWith('https://wa.me/'))
                        ? `<a href="${escapeHtml(p.whatsapp)}" target="_blank" rel="noopener" class="mt-1.5 inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2 py-1 text-[0.68rem] font-semibold text-emerald-700 hover:bg-emerald-100">Hubungi WhatsApp</a>`
                        : '';

                    lf.pointDatasets[layerKey].push({
                        lat: Number(lat),
                        lon: Number(lon),
                        shortLabel: p.title || meta.label,
                        tooltip: p.title ? `<strong>${safeTitle}</strong><br><span style="font-size:0.65rem;opacity:0.85;">${meta.label}</span>` : null,
                        popup: `
                            <div class="p-2 text-xs">
                                <span class="inline-block rounded px-1.5 py-0.5 text-[0.65rem] font-bold ${badgeClass}">${safeType}</span>
                                <p class="mt-1 font-bold text-stone-900">${safeTitle}</p>
                                ${safeSubtitle ? `<p class="text-stone-600">${safeSubtitle}</p>` : ''}
                                ${safeTagline}
                                ${waLink}
                            </div>
                        `,
                    });
                } else {
                    polyFeatures.push(feat);
                }
            });

            if (polyFeatures.length > 0) {
                const group = L.geoJSON(polyFeatures, {
                    style: (feature) => ({
                        color: feature?.properties?.color || meta.color,
                        weight: 2,
                        fillColor: feature?.properties?.color || meta.color,
                        fillOpacity: 0.25
                    }),
                    onEachFeature: (feature, layer) => {
                        const p = feature?.properties || {};
                        const safeTitle = escapeHtml(p.title || meta.label);
                        const safeType = escapeHtml(p.type || meta.label);
                        const safeSubtitle = escapeHtml(p.subtitle || '');
                        if (p.title) {
                            layer.bindTooltip(`<strong>${safeTitle}</strong><br><span style="font-size:0.65rem;opacity:0.85;">${meta.label}</span>`, { direction: 'top', opacity: 0.95 });
                        }
                        layer.bindPopup(`
                            <div class="p-2 text-xs">
                                <span class="inline-block rounded px-1.5 py-0.5 text-[0.65rem] font-bold ${badgeClass}">${safeType}</span>
                                <p class="mt-1 font-bold text-stone-900">${safeTitle}</p>
                                ${safeSubtitle ? `<p class="text-stone-600">${safeSubtitle}</p>` : ''}
                            </div>
                        `);
                    }
                });
                lf.staticLayers[layerKey] = group;
                if (this.activeLayers[layerKey]) {
                    group.addTo(lf.map);
                }
            }
        });

        // 5. Health, Faskes & Stunting Layer (Clustered Points)
        if (this.layersData.health && this.layersData.health.length > 0) {
            this.layersData.health.forEach((feat) => {
                if (!feat?.geometry?.coordinates) return;
                const [lon, lat] = feat.geometry.coordinates;
                if (!Number.isFinite(Number(lat)) || !Number.isFinite(Number(lon))) return;
                const p = feat.properties || {};
                lf.pointDatasets.health.push({
                    lat: Number(lat),
                    lon: Number(lon),
                    shortLabel: p.title || 'Faskes',
                    tooltip: p.title ? `<strong>${p.title}</strong><br><span style="font-size:0.65rem;opacity:0.85;">${p.type || 'Kesehatan'}</span>` : null,
                    popup: `
                        <div class="p-2 text-xs">
                            <span class="inline-block rounded px-1.5 py-0.5 text-[0.65rem] font-bold bg-pink-100 text-pink-800">${p.type || 'KESEHATAN'}</span>
                            <p class="mt-1 font-bold text-stone-900">${p.title || ''}</p>
                            <p class="text-stone-600">${p.subtitle || ''}</p>
                            ${p.address ? `<p class="mt-0.5 text-stone-500">${p.address}</p>` : ''}
                            ${p.phone ? `<p class="text-stone-500">Telp: ${p.phone}</p>` : ''}
                        </div>
                    `,
                });
            });
        }

        // 6. Complaints Layer (Clustered Points + Pulse Darurat)
        if (this.layersData.complaints && this.layersData.complaints.length > 0) {
            this.layersData.complaints.forEach((feat) => {
                if (!feat?.geometry?.coordinates) return;
                const [lon, lat] = feat.geometry.coordinates;
                if (!Number.isFinite(Number(lat)) || !Number.isFinite(Number(lon))) return;
                const p = feat.properties || {};
                lf.pointDatasets.complaints.push({
                    lat: Number(lat),
                    lon: Number(lon),
                    size: p.is_emergency ? 32 : 28,
                    pulse: !!p.is_emergency,
                    shortLabel: p.title || 'Pengaduan',
                    tooltip: p.title ? `<strong>${p.title}</strong><br><span style="font-size:0.65rem;opacity:0.85;">Pengaduan${p.is_emergency ? ' Darurat' : ''}</span>` : null,
                    popup: `
                        <div class="p-2 text-xs">
                            <span class="inline-block rounded px-1.5 py-0.5 text-[0.65rem] font-bold ${p.is_emergency ? 'bg-rose-100 text-rose-800' : 'bg-stone-100 text-stone-800'}">PENGADUAN ${p.urgency || ''}</span>
                            <p class="mt-1 font-bold text-stone-900">${p.title || ''}</p>
                            <p class="text-stone-600">${p.subtitle || ''}</p>
                        </div>
                    `,
                });
            });
        }

        // 7. Family Cards Layer (Clustered Points — tampil Kepala Keluarga)
        if (this.layersData.families && this.layersData.families.length > 0) {
            this.layersData.families.forEach((feat) => {
                if (!feat?.geometry?.coordinates) return;
                const [lon, lat] = feat.geometry.coordinates;
                if (!Number.isFinite(Number(lat)) || !Number.isFinite(Number(lon))) return;
                const p = feat.properties || {};
                const headName = p.head_name || p.title || 'Kepala Keluarga';
                lf.pointDatasets.families.push({
                    lat: Number(lat),
                    lon: Number(lon),
                    shortLabel: headName,
                    tooltip: `<strong>KK · ${headName}</strong>${p.kk_number ? `<br><span style="font-size:0.65rem;opacity:0.85;">No. KK ${p.kk_number}</span>` : ''}`,
                    popup: `
                        <div class="p-2 text-xs">
                            <span class="inline-block rounded px-1.5 py-0.5 text-[0.65rem] font-bold bg-teal-100 text-teal-800">RUMAH KK</span>
                            <p class="mt-1 text-[0.68rem] uppercase tracking-wide text-stone-400 font-bold">Kepala Keluarga</p>
                            <p class="font-bold text-stone-900 text-sm">${headName}</p>
                            ${p.kk_number ? `<p class="mt-0.5 text-stone-600">No. KK: <strong class="font-mono">${p.kk_number}</strong></p>` : ''}
                            ${p.member_count ? `<p class="text-stone-600">Anggota: <strong>${p.member_count} jiwa</strong></p>` : ''}
                            ${p.address ? `<p class="mt-0.5 text-stone-500">${p.address}</p>` : ''}
                        </div>
                    `,
                });
            });
        }

        // 8. Facilities Layer (Clustered Points)
        if (this.layersData.facilities && this.layersData.facilities.length > 0) {
            this.layersData.facilities.forEach((feat) => {
                if (!feat?.geometry?.coordinates) return;
                const [lon, lat] = feat.geometry.coordinates;
                if (!Number.isFinite(Number(lat)) || !Number.isFinite(Number(lon))) return;
                const p = feat.properties || {};
                lf.pointDatasets.facilities.push({
                    lat: Number(lat),
                    lon: Number(lon),
                    shortLabel: p.title || 'Fasilitas',
                    tooltip: p.title ? `<strong>${p.title}</strong>` : null,
                    popup: `
                        <div class="p-2 text-xs">
                            <span class="inline-block rounded px-1.5 py-0.5 text-[0.65rem] font-bold bg-emerald-100 text-emerald-800">FASILITAS</span>
                            <p class="mt-1 font-bold text-stone-900">${p.title || ''}</p>
                            <p class="text-stone-600">${p.subtitle || ''}</p>
                        </div>
                    `,
                });
            });
        }

        this.renderAllClusters();
    }
    };
};

document.addEventListener('alpine:init', () => {
    Alpine.data('villageUnifiedGisComponent', (options) => window.villageUnifiedGisComponent(options));
    Alpine.data('leafletAreaMap', (options) => {
        const lf = {
            map: null,
            layers: null,
            parentLayer: null,
            siblingsLayer: null,
            officeMarker: null,
            drawControl: null,
            formEl: null,
            onFormSubmit: null,
        };

        return {
        searchQuery: '',
        searching: false,

        flyTo(lat, lon, zoom = 15) {
            lf.map?.flyTo([Number(lat), Number(lon)], zoom, { animate: true, duration: 1.2 });
        },

        fitParent() {
            if (lf.parentLayer && lf.parentLayer.getLayers().length) {
                try {
                    const bounds = lf.parentLayer.getBounds();
                    if (bounds && bounds.isValid()) {
                        lf.map?.fitBounds(bounds, { padding: [36, 36], animate: true });
                    }
                } catch (e) {
                    console.warn('fitParent failed:', e);
                }
            }
        },

        fitCurrent() {
            if (lf.layers && lf.layers.getLayers().length) {
                try {
                    const bounds = lf.layers.getBounds();
                    if (bounds && bounds.isValid()) {
                        lf.map?.fitBounds(bounds, { padding: [30, 30], animate: true });
                    }
                } catch (e) {
                    console.warn('fitCurrent failed:', e);
                }
            }
        },

        init() {
            lf.map = makeBaseMap(this.$refs.map, options, (lat, lon) => {
                if (typeof this.setCoordinate === 'function' && options.editable) {
                    this.setCoordinate(lat, lon);
                }
            });

            // 1. Initialize Active Target Layer
            lf.layers = L.featureGroup().addTo(lf.map);

            // 2. Initialize Drawing Toolbar (ALWAYS mounted for editable map, placed at 'topleft' below zoom controls)
            if (options.editable) {
                try {
                    const drawControl = new L.Control.Draw({
                        position: 'topleft',
                        draw: {
                            polygon: {
                                allowIntersection: false,
                                showArea: true,
                                metric: true,
                                shapeOptions: {
                                    color: '#059669', // Emerald
                                    weight: 3,
                                    fillColor: '#10b981',
                                    fillOpacity: 0.25,
                                },
                            },
                            marker: false,
                            circle: false,
                            circlemarker: false,
                            polyline: false,
                            rectangle: false,
                        },
                        edit: {
                            featureGroup: lf.layers,
                            remove: true,
                        },
                    });
                    lf.drawControl = drawControl;
                    lf.map.addControl(drawControl);

                    lf.map.on(L.Draw.Event.CREATED, (event) => {
                        lf.layers.clearLayers();
                        lf.layers.addLayer(event.layer);
                        this.syncGeometry();
                    });
                    lf.map.on(L.Draw.Event.EDITED, () => this.syncGeometry());
                    lf.map.on(L.Draw.Event.DELETED, () => this.syncGeometry());
                    lf.map.on(L.Draw.Event.EDITVERTEX, () => this.syncGeometry());
                    lf.map.on(L.Draw.Event.EDITMOVE, () => this.syncGeometry());
                    lf.map.on(L.Draw.Event.EDITRESIZE, () => this.syncGeometry());
                    lf.map.on(L.Draw.Event.EDITSTOP, () => this.syncGeometry());

                    // Commit perubahan vertex otomatis jika user langsung klik tombol "Simpan Batas" tanpa klik tombol Save kecil Leaflet-Draw
                    lf.formEl = this.$el.closest('form');
                    if (lf.formEl) {
                        lf.onFormSubmit = () => {
                            this.commitAndSyncGeometry();
                        };
                        lf.formEl.addEventListener('submit', lf.onFormSubmit, true);
                    }
                    this.$el._commitAndGetGeoJson = () => this.commitAndSyncGeometry();
                } catch (e) {
                    console.error('Failed to initialize Leaflet Draw control:', e);
                }
            }

            // 3. Render Active Target Geometry if provided
            try {
                const geometry = parseGeometry(options.geojson);
                if (geometry) {
                    L.geoJSON(geometry, {
                        style: {
                            color: '#059669', // Emerald
                            weight: 3,
                            fillColor: '#10b981',
                            fillOpacity: 0.25,
                        },
                        onEachFeature: (feature, layer) => {
                            const label = feature?.properties?.label;
                            if (label) {
                                layer.bindTooltip(`🟢 <strong>${label}</strong>`, {
                                    sticky: true,
                                    direction: 'top',
                                });
                                layer.bindPopup(`<div class="p-1 text-xs font-semibold text-stone-800">${label}</div>`);
                            }
                        },
                    }).eachLayer((layer) => lf.layers.addLayer(layer));
                }
            } catch (e) {
                console.error('Failed to render current geometry:', e);
            }

            // 3b. Render Kantor Desa pin if coordinates provided
            const oLat = Number(options.officeLatitude);
            const oLon = Number(options.officeLongitude);
            if (options.officeLatitude !== null && options.officeLatitude !== undefined && options.officeLatitude !== '' && Number.isFinite(oLat) && Number.isFinite(oLon)) {
                const officeIcon = L.divIcon({
                    className: 'village-office-pin-icon',
                    iconSize: [32, 32],
                    iconAnchor: [16, 16],
                    popupAnchor: [0, -16],
                    tooltipAnchor: [0, -16],
                    html: '<div style="width:32px;height:32px;border-radius:9999px;background:#047857;border:2.5px solid #ffffff;box-shadow:0 3px 8px rgba(15,23,42,0.34);display:flex;align-items:center;justify-content:center;color:#ffffff;"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M3 10h18"/><path d="m12 3 9 5H3l9-5Z"/><path d="M5 10v11"/><path d="M9 10v11"/><path d="M15 10v11"/><path d="M19 10v11"/></svg></div>',
                });
                const officeLabel = options.officeLabel || 'Kantor Desa';
                lf.officeMarker = L.marker([oLat, oLon], { icon: officeIcon }).addTo(lf.map);
                lf.officeMarker.bindTooltip(`<strong>${officeLabel}</strong>`, { direction: 'top', opacity: 0.96 });
                lf.officeMarker.bindPopup(`
                    <div class="p-1.5 text-xs">
                        <span class="inline-block rounded bg-emerald-100 px-1.5 py-0.5 text-[0.65rem] font-bold text-emerald-800">KANTOR DESA</span>
                        <p class="mt-1 font-bold text-stone-900">${officeLabel}</p>
                        ${options.officeAddress ? `<p class="mt-0.5 text-stone-600">${options.officeAddress}</p>` : ''}
                        <p class="mt-0.5 font-mono text-[10px] text-stone-400">${oLat.toFixed(6)}, ${oLon.toFixed(6)}</p>
                    </div>
                `);
            }

            // 4. Render Parent Boundary (Batas Induk) if provided
            if (options.parentGeojson) {
                try {
                    const parentGeometry = parseGeometry(options.parentGeojson);
                    if (parentGeometry) {
                        lf.parentLayer = L.geoJSON(parentGeometry, {
                            style: {
                                color: '#1d4ed8', // Blue-700: Bold, visible border
                                weight: 3.5,
                                dashArray: '6, 6',
                                fillColor: '#3b82f6', // Blue-500
                                fillOpacity: 0.16, // Clearly visible tint over the parent area
                            },
                            onEachFeature: (feature, layer) => {
                                const label = options.parentLabel || 'Batas Wilayah Induk';
                                layer.bindTooltip(`🔵 <strong>${label}</strong> (Batas Induk)`, {
                                    sticky: true,
                                    direction: 'top',
                                    className: 'parent-boundary-tooltip',
                                });
                            },
                        }).addTo(lf.map);
                    }
                } catch (e) {
                    console.error('Failed to render parent boundary:', e);
                }
            }

            // 5. Render Other Registered Boundaries (Siblings) if provided
            if (Array.isArray(options.siblingGeojsons) && options.siblingGeojsons.length) {
                try {
                    lf.siblingsLayer = L.featureGroup().addTo(lf.map);
                    options.siblingGeojsons.forEach((item) => {
                        if (!item || !item.geojson) return;
                        const siblingGeom = parseGeometry(item.geojson);
                        if (siblingGeom) {
                            L.geoJSON(siblingGeom, {
                                style: {
                                    color: '#d97706', // Amber-600
                                    weight: 2,
                                    dashArray: '5, 5',
                                    fillColor: '#f59e0b',
                                    fillOpacity: 0.06,
                                },
                                onEachFeature: (feature, layer) => {
                                    const label = item.label || 'Wilayah Terdaftar Lain';
                                    layer.bindTooltip(`🟠 <strong>${label}</strong>`, {
                                        sticky: true,
                                        direction: 'top',
                                    });
                                },
                            }).addTo(lf.siblingsLayer);
                        }
                    });
                } catch (e) {
                    console.error('Failed to render sibling boundaries:', e);
                }
            }

            // 6. Safe fitBounds helper (mencakup polygon batas dan titik kantor desa)
            const applyBounds = () => {
                try {
                    const combined = L.latLngBounds([]);
                    let hasBounds = false;

                    if (lf.layers && lf.layers.getLayers().length) {
                        const b = lf.layers.getBounds();
                        if (b && b.isValid()) {
                            combined.extend(b);
                            hasBounds = true;
                        }
                    }
                    if (lf.officeMarker) {
                        combined.extend(lf.officeMarker.getLatLng());
                        hasBounds = true;
                    }
                    if (hasBounds) {
                        if (lf.layers && lf.layers.getLayers().length) {
                            lf.map?.fitBounds(combined, { padding: [30, 30], maxZoom: 16, animate: false });
                        } else if (lf.officeMarker) {
                            lf.map?.setView(lf.officeMarker.getLatLng(), options.selectionZoom || 15, { animate: false });
                        }
                        return;
                    }
                    if (lf.parentLayer && lf.parentLayer.getLayers().length) {
                        const pBounds = lf.parentLayer.getBounds();
                        if (pBounds && pBounds.isValid()) {
                            lf.map?.fitBounds(pBounds, { padding: [36, 36], animate: false });
                            return;
                        }
                    }
                } catch (e) {
                    console.warn('Initial fitBounds skipped/deferred:', e);
                }
            };

            // Invalidate size and apply bounds in progressive timeouts to accommodate modal transitions
            setTimeout(() => {
                lf.map?.invalidateSize();
                applyBounds();
            }, 100);

            setTimeout(() => {
                lf.map?.invalidateSize();
                applyBounds();
            }, 300);

            setTimeout(() => {
                lf.map?.invalidateSize();
            }, 700);
        },

        destroy() {
            if (lf.formEl && lf.onFormSubmit) {
                lf.formEl.removeEventListener('submit', lf.onFormSubmit, true);
                lf.formEl = null;
                lf.onFormSubmit = null;
            }
            if (lf.map) {
                lf.map.stop();
                lf.map.remove();
                lf.map = null;
                lf.parentLayer = null;
                lf.siblingsLayer = null;
                lf.layers = null;
                lf.officeMarker = null;
                lf.drawControl = null;
            }
        },

        commitAndSyncGeometry() {
            try {
                const editToolbar = lf.drawControl?._toolbars?.edit;
                const activeMode = editToolbar?._activeMode;
                if (activeMode && activeMode.handler && typeof activeMode.handler.save === 'function') {
                    activeMode.handler.save();
                }
            } catch (e) {
                // ignore if edit mode already closed
            }
            return this.syncGeometry();
        },

        syncGeometry() {
            const layer = lf.layers?.getLayers?.()[0];
            const geometry = layer ? layer.toGeoJSON().geometry : null;
            const serialized = geometry ? JSON.stringify(geometry) : '';
            if (this.$wire && typeof this.$wire.set === 'function') {
                this.$wire.set('geometryGeoJson', serialized, false);
            }
            return serialized;
        },
        };
    });

    Alpine.data('stuntingMap', (options) => {
        let map = null;
        let dataLayer = null;

        return {
            init() {
                map = makeBaseMap(this.$refs.map, options, (lat, lon) => {
                    if (typeof this.setCoordinate === 'function' && options.editable) {
                        this.setCoordinate(lat, lon);
                    }
                });
                const data = parseGeometry(options.geojson);
                if (data) {
                    dataLayer = L.geoJSON(data, {
                        style: feature => ({ color: feature.properties?.color || '#059669', weight: 2.5, fillOpacity: 0.18 }),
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
                    }).addTo(map);
                }

                const syncViewport = () => {
                    if (!map) return;
                    map.invalidateSize({ animate: false });
                    if (dataLayer && dataLayer.getLayers().length) {
                        const bounds = dataLayer.getBounds();
                        if (bounds && bounds.isValid()) {
                            map.fitBounds(bounds, { padding: [36, 36], maxZoom: 15, animate: false });
                            return;
                        }
                    }
                    if (options.defaultLatitude && options.defaultLongitude) {
                        map.setView([Number(options.defaultLatitude), Number(options.defaultLongitude)], options.defaultZoom || 14, { animate: false });
                    }
                };

                syncViewport();
                setTimeout(syncViewport, 150);
                setTimeout(syncViewport, 400);
            },
            destroy() { map?.stop(); map?.remove(); map = null; dataLayer = null; },
        };
    });

    Alpine.data('taxObjectMap', (options) => ({
        map: null,
        layers: null,
        request: null,
        timer: null,
        message: 'Memuat lokasi objek…',

        init() {
            this.map = makeBaseMap(this.$refs.map, options, (lat, lon) => {
                if (typeof this.setCoordinate === 'function' && options.editable) {
                    this.setCoordinate(lat, lon);
                }
            });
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
            if (!this.map) return;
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
            this.map?.off('moveend');
            clearTimeout(this.timer);
            this.request?.abort();
            this.map?.stop();
            this.map?.remove();
            this.map = null;
        },
    }));

    Alpine.data('leafletCoordinatePicker', (options) => {
        const lf = { map: null, marker: null };

        return {
        latitude: options.latitude,
        longitude: options.longitude,
        syncing: false,
        searchQuery: '',
        searching: false,

        flyTo(lat, lon, zoom = 16) {
            lf.map?.flyTo([Number(lat), Number(lon)], zoom, { animate: true, duration: 1.2 });
        },

        useCurrentLocation() {
            if (!navigator.geolocation) {
                alert('Fitur GPS tidak didukung peramban.');
                return;
            }
            navigator.geolocation.getCurrentPosition(
                ({ coords }) => {
                    this.setCoordinate(coords.latitude, coords.longitude);
                },
                () => {
                    alert('Tidak dapat mendeteksi lokasi GPS atau izin akses lokasi belum diberikan.');
                },
                { enableHighAccuracy: true, timeout: 8000 }
            );
        },

        init() {
            lf.map = makeBaseMap(this.$refs.map, options, (lat, lon) => {
                if (typeof this.setCoordinate === 'function' && options.editable) {
                    this.setCoordinate(lat, lon);
                }
            });
            this.updateMarker(false);

            if (options.editable) {
                lf.map.on('click', ({ latlng }) => this.setCoordinate(latlng.lat, latlng.lng));
            }

            this.$watch('latitude', () => this.updateMarker());
            this.$watch('longitude', () => this.updateMarker());

            const refreshView = () => {
                if (!lf.map) return;
                try {
                    lf.map.invalidateSize();
                    if (this.validCoordinate()) {
                        const point = [Number(this.latitude), Number(this.longitude)];
                        lf.map.setView(point, options.selectionZoom || 16, { animate: false });
                    } else if (options.defaultLatitude && options.defaultLongitude) {
                        lf.map.setView([Number(options.defaultLatitude), Number(options.defaultLongitude)], options.defaultZoom || 14, { animate: false });
                    }
                } catch (e) {
                    // ignore
                }
            };
            setTimeout(refreshView, 120);
            setTimeout(refreshView, 350);
        },

        destroy() {
            lf.map?.stop();
            lf.map?.remove();
            lf.map = null;
            lf.marker = null;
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
            if (!lf.map || this.syncing) return;
            if (!this.validCoordinate()) {
                lf.marker?.remove();
                lf.marker = null;
                return;
            }
            const point = [Number(this.latitude), Number(this.longitude)];

            if (!lf.marker) {
                const icon = L.divIcon({
                    className: '',
                    html: '<span class="block h-5 w-5 rounded-full border-[3px] border-white bg-emerald-600 shadow-lg"></span>',
                    iconSize: [20, 20],
                    iconAnchor: [10, 10],
                });
                lf.marker = L.marker(point, { draggable: options.editable, icon }).addTo(lf.map);
                if (options.editable) {
                    lf.marker.on('dragend', () => {
                        const latlng = lf.marker.getLatLng();
                        this.setCoordinate(latlng.lat, latlng.lng);
                    });
                }
            } else {
                lf.marker.setLatLng(point);
            }

            const targetZoom = options.selectionZoom || 16;
            if (shouldPan) {
                lf.map.setView(point, Math.max(lf.map.getZoom(), targetZoom), { animate: true });
            } else {
                lf.map.setView(point, targetZoom, { animate: false });
            }
        },

        setCoordinate(latitude, longitude) {
            this.syncing = true;
            this.latitude = Number(latitude).toFixed(7);
            this.longitude = Number(longitude).toFixed(7);
            lf.marker?.setLatLng([latitude, longitude]);
            this.syncing = false;
            this.updateMarker(true);
        },
        };
    });
});
