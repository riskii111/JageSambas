(function (global) {
    'use strict';

    const SAMBAS_BOUNDS = [[108.9031, 0.96402], [109.75031, 2.0813]];
    const SAMBAS_CENTER = [109.326705, 1.52266];
    const BOUNDS = [[108.78, 0.88], [109.88, 2.20]];
    const FALLBACK_BBOX = {
        minLng: 108.85,
        maxLng: 109.76,
        minLat: 0.95,
        maxLat: 2.12
    };
    const MIN_ZOOM = 6;
    const MAX_ZOOM = 20;
    const BOUNDARY_URL = '/data/batas_kabupaten_sambas.geojson';

    let boundaryPromise = null;
    let cachedBoundary = null;
    let toastTimer = null;

    function isFiniteCoord(lng, lat) {
        return typeof lng === 'number' && typeof lat === 'number' && Number.isFinite(lng) && Number.isFinite(lat);
    }

    function inFallbackBbox(lng, lat) {
        if (!isFiniteCoord(lng, lat)) return false;
        return lng >= FALLBACK_BBOX.minLng
            && lng <= FALLBACK_BBOX.maxLng
            && lat >= FALLBACK_BBOX.minLat
            && lat <= FALLBACK_BBOX.maxLat;
    }

    function loadBoundary() {
        if (cachedBoundary) {
            return Promise.resolve(cachedBoundary);
        }
        if (!boundaryPromise) {
            boundaryPromise = fetch(BOUNDARY_URL, { credentials: 'same-origin' })
                .then(function (res) {
                    if (!res.ok) {
                        throw new Error('HTTP ' + res.status);
                    }
                    return res.json();
                })
                .then(function (data) {
                    cachedBoundary = data;
                    return data;
                })
                .catch(function (err) {
                    boundaryPromise = null;
                    console.warn('Gagal memuat batas Kabupaten Sambas:', err);
                    return null;
                });
        }
        return boundaryPromise;
    }

    function getGeometries(geojson) {
        if (!geojson) return [];
        if (geojson.type === 'FeatureCollection' && Array.isArray(geojson.features)) {
            return geojson.features
                .map(function (f) { return f && f.geometry; })
                .filter(Boolean);
        }
        if (geojson.type === 'Feature' && geojson.geometry) {
            return [geojson.geometry];
        }
        if (geojson.type === 'Polygon' || geojson.type === 'MultiPolygon') {
            return [geojson];
        }
        return [];
    }

    function ensureClosedRing(ring) {
        if (!Array.isArray(ring) || ring.length < 3) return null;
        const first = ring[0];
        const last = ring[ring.length - 1];
        if (!first || !last) return null;
        if (first[0] === last[0] && first[1] === last[1]) {
            return ring;
        }
        return ring.concat([[first[0], first[1]]]);
    }

    function buildMaskFeature(geojson) {
        const worldRing = [
            [-180, -85],
            [180, -85],
            [180, 85],
            [-180, 85],
            [-180, -85]
        ];
        const holes = [];
        const geometries = getGeometries(geojson);

        geometries.forEach(function (geom) {
            if (geom.type === 'Polygon' && Array.isArray(geom.coordinates) && geom.coordinates[0]) {
                const outer = ensureClosedRing(geom.coordinates[0]);
                if (outer) holes.push(outer);
            } else if (geom.type === 'MultiPolygon' && Array.isArray(geom.coordinates)) {
                geom.coordinates.forEach(function (poly) {
                    if (Array.isArray(poly) && poly[0]) {
                        const outer = ensureClosedRing(poly[0]);
                        if (outer) holes.push(outer);
                    }
                });
            }
        });

        return {
            type: 'Feature',
            properties: {},
            geometry: {
                type: 'Polygon',
                coordinates: [worldRing].concat(holes)
            }
        };
    }

    function pointInRing(x, y, ring) {
        if (!Array.isArray(ring) || ring.length < 3) return false;
        let inside = false;
        for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
            const xi = ring[i][0];
            const yi = ring[i][1];
            const xj = ring[j][0];
            const yj = ring[j][1];

            const intersect = ((yi > y) !== (yj > y))
                && (x < ((xj - xi) * (y - yi)) / ((yj - yi) || 1e-12) + xi);
            if (intersect) inside = !inside;
        }
        return inside;
    }

    function pointInPolygonCoords(x, y, rings) {
        if (!Array.isArray(rings) || rings.length === 0) return false;
        if (!pointInRing(x, y, rings[0])) return false;
        for (let i = 1; i < rings.length; i++) {
            if (pointInRing(x, y, rings[i])) return false;
        }
        return true;
    }

    function pointInGeometry(x, y, geom) {
        if (!geom || !geom.coordinates) return false;
        if (geom.type === 'Polygon') {
            return pointInPolygonCoords(x, y, geom.coordinates);
        }
        if (geom.type === 'MultiPolygon') {
            for (let i = 0; i < geom.coordinates.length; i++) {
                if (pointInPolygonCoords(x, y, geom.coordinates[i])) {
                    return true;
                }
            }
        }
        return false;
    }

    function isPointInSambas(lng, lat) {
        const x = Number(lng);
        const y = Number(lat);
        if (!isFiniteCoord(x, y)) return false;

        if (!cachedBoundary) {
            return inFallbackBbox(x, y);
        }

        const geometries = getGeometries(cachedBoundary);
        if (geometries.length === 0) {
            return inFallbackBbox(x, y);
        }

        for (let i = 0; i < geometries.length; i++) {
            if (pointInGeometry(x, y, geometries[i])) {
                return true;
            }
        }
        return false;
    }

    function isPointInSambasAsync(lng, lat) {
        return loadBoundary()
            .then(function () {
                return isPointInSambas(lng, lat);
            })
            .catch(function () {
                return inFallbackBbox(Number(lng), Number(lat));
            });
    }

    function ensureMaskLayerOrder(map) {
        if (!map || !map.getLayer) return;

        // Pastikan layer raster berada di bawah mask luar
        if (map.getLayer('sambas-mask-fill')) {
            [
                'kerawanan-raster-layer',
                'bpbd-kerawanan-raster-layer',
                'desa-kerawanan-raster-layer',
                'posko-kerawanan-raster-layer',
                'lapor-kerawanan-raster-layer'
            ].forEach(function (rasterId) {
                if (map.getLayer(rasterId)) {
                    try {
                        map.moveLayer(rasterId, 'sambas-mask-fill');
                    } catch (e) {
                        // Abaikan jika layer sedang transisi
                    }
                }
            });
        }

        // Pastikan layer vektor overlay & pin desa banjir berada di atas mask & garis batas
        const vectorOverlays = [
            'sungai-osm-casing',
            'sungai-osm-main',
            'bpbd-sungai-casing',
            'bpbd-sungai-main',
            'desa-sungai-casing',
            'desa-sungai-main',
            'batas-das-fill',
            'batas-das-line',
            'bpbd-das-fill',
            'bpbd-das-line',
            'desa-das-fill',
            'desa-das-line',
            'evac-route-casing',
            'evac-route-line',
            'village-points-circle',
            'bpbd-village-points-circle',
            'desa-village-points-circle',
            'posko-village-points-circle',
            'lapor-village-points-circle'
        ];
        vectorOverlays.forEach(function (layerId) {
            if (map.getLayer(layerId)) {
                try {
                    map.moveLayer(layerId);
                } catch (e) {
                    // Abaikan jika tidak tersedia
                }
            }
        });
    }

    function attachMaskLayers(map, geojson, options) {
        if (!map || !geojson) return;

        const beforeId = options && options.beforeId && map.getLayer(options.beforeId)
            ? options.beforeId
            : undefined;

        if (!map.getSource('sambas-mask-source')) {
            map.addSource('sambas-mask-source', {
                type: 'geojson',
                data: buildMaskFeature(geojson)
            });
        }

        if (!map.getLayer('sambas-mask-fill')) {
            map.addLayer({
                id: 'sambas-mask-fill',
                type: 'fill',
                source: 'sambas-mask-source',
                paint: {
                    'fill-color': '#0F172A',
                    'fill-opacity': 0.68
                }
            }, beforeId);
        }

        if (!map.getSource('sambas-boundary-source')) {
            map.addSource('sambas-boundary-source', {
                type: 'geojson',
                data: geojson
            });
        }

        if (!map.getLayer('sambas-boundary-casing')) {
            map.addLayer({
                id: 'sambas-boundary-casing',
                type: 'line',
                source: 'sambas-boundary-source',
                layout: {
                    'line-join': 'round',
                    'line-cap': 'round'
                },
                paint: {
                    'line-color': '#FFFFFF',
                    'line-width': 3.5,
                    'line-opacity': 0.7
                }
            }, beforeId);
        }

        if (!map.getLayer('sambas-boundary-line')) {
            map.addLayer({
                id: 'sambas-boundary-line',
                type: 'line',
                source: 'sambas-boundary-source',
                layout: {
                    'line-join': 'round',
                    'line-cap': 'round'
                },
                paint: {
                    'line-color': '#0F2A1D',
                    'line-width': 1.8,
                    'line-opacity': 0.95
                }
            }, beforeId);
        }

        ensureMaskLayerOrder(map);
    }

    function mercY(lat) {
        return (180 - (180 / Math.PI) * Math.log(Math.tan(Math.PI / 4 + (lat * Math.PI) / 360))) / 360;
    }

    function computeResponsiveViewport(width, height) {
        const w = (typeof width === 'number' && Number.isFinite(width) && width > 0) ? width : 360;
        const h = (typeof height === 'number' && Number.isFinite(height) && height > 0) ? height : 360;
        const isCompact = w < 500 || h < 320;
        const padX = isCompact ? 16 : 28;
        const padY = isCompact ? 16 : 24;
        const availW = Math.max(80, w - 2 * padX);
        const availH = Math.max(80, h - 2 * padY);

        const minLng = SAMBAS_BOUNDS[0][0];
        const minLat = SAMBAS_BOUNDS[0][1];
        const maxLng = SAMBAS_BOUNDS[1][0];
        const maxLat = SAMBAS_BOUNDS[1][1];

        const lngFraction = (maxLng - minLng) / 360;
        const latFraction = Math.abs(mercY(maxLat) - mercY(minLat));

        const zoomX = Math.log2(availW / (512 * lngFraction));
        const zoomY = Math.log2(availH / (512 * latFraction));
        const fitZoom = Math.min(zoomX, zoomY);
        const minZoom = Math.max(5.5, Math.min(10, Number((fitZoom - 0.15).toFixed(2))));

        const worldPx = 512 * Math.pow(2, minZoom);
        const viewSpanLng = (w / worldPx) * 360;
        const viewSpanLat = (h / worldPx) * 360 * Math.cos((SAMBAS_CENTER[1] * Math.PI) / 180);

        const halfLng = Math.max((maxLng - minLng) / 2 + 0.12, viewSpanLng / 2 + 0.08);
        const halfLat = Math.max((maxLat - minLat) / 2 + 0.12, viewSpanLat / 2 + 0.08);

        const maxBounds = [
            [Number((SAMBAS_CENTER[0] - halfLng).toFixed(5)), Number((SAMBAS_CENTER[1] - halfLat).toFixed(5))],
            [Number((SAMBAS_CENTER[0] + halfLng).toFixed(5)), Number((SAMBAS_CENTER[1] + halfLat).toFixed(5))]
        ];

        return {
            fitZoom: Number(fitZoom.toFixed(2)),
            minZoom: minZoom,
            maxBounds: maxBounds
        };
    }

    function syncResponsiveViewport(map) {
        if (!map) return null;
        const container = typeof map.getContainer === 'function' ? map.getContainer() : null;
        const width = container ? container.clientWidth : 0;
        const height = container ? container.clientHeight : 0;
        const vp = computeResponsiveViewport(width, height);

        if (typeof map.setMaxBounds === 'function') {
            map.setMaxBounds(vp.maxBounds);
        }
        if (typeof map.setMinZoom === 'function') {
            map.setMinZoom(vp.minZoom);
        }
        if (typeof map.getZoom === 'function' && typeof map.setZoom === 'function' && map.getZoom() < vp.minZoom) {
            map.setZoom(vp.minZoom);
        }
        return vp;
    }

    function applyMask(map, options) {
        if (!map) return Promise.resolve(false);
        const opts = options || {};

        syncResponsiveViewport(map);
        if (!map.__sambasViewportBound && typeof map.on === 'function') {
            map.__sambasViewportBound = true;
            map.on('resize', function () {
                syncResponsiveViewport(map);
            });
        }

        const run = function () {
            syncResponsiveViewport(map);
            return loadBoundary().then(function (geojson) {
                if (!geojson) return false;
                attachMaskLayers(map, geojson, opts);
                return true;
            });
        };

        if (typeof map.isStyleLoaded === 'function' && map.isStyleLoaded()) {
            return run();
        }

        return new Promise(function (resolve) {
            map.once('load', function () {
                run().then(resolve).catch(function () { resolve(false); });
            });
        });
    }

    function getMapOptions(overrides) {
        return Object.assign(
            {
                minZoom: 5.5,
                maxZoom: MAX_ZOOM,
                renderWorldCopies: false
            },
            overrides || {}
        );
    }

    function notifyOutsideSambas(message) {
        const text = message || 'Lokasi berada di luar wilayah Kabupaten Sambas.';
        let toast = document.getElementById('sambas-guard-toast');

        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'sambas-guard-toast';
            toast.setAttribute('role', 'alert');
            toast.style.position = 'fixed';
            toast.style.bottom = '24px';
            toast.style.left = '50%';
            toast.style.transform = 'translateX(-50%) translateY(12px)';
            toast.style.zIndex = '9999';
            toast.style.maxWidth = 'min(92vw, 440px)';
            toast.style.padding = '12px 18px';
            toast.style.borderRadius = '14px';
            toast.style.background = 'rgba(15, 23, 42, 0.94)';
            toast.style.color = '#F8FAFC';
            toast.style.border = '1px solid rgba(248, 113, 113, 0.55)';
            toast.style.boxShadow = '0 14px 32px rgba(15, 23, 42, 0.35)';
            toast.style.fontFamily = "'Plus Jakarta Sans', system-ui, -apple-system, sans-serif";
            toast.style.fontSize = '13px';
            toast.style.fontWeight = '600';
            toast.style.lineHeight = '1.45';
            toast.style.display = 'flex';
            toast.style.alignItems = 'center';
            toast.style.gap = '10px';
            toast.style.opacity = '0';
            toast.style.pointerEvents = 'none';
            toast.style.transition = 'opacity 0.2s ease, transform 0.2s ease';

            const icon = document.createElement('span');
            icon.textContent = '⚠️';
            icon.style.fontSize = '16px';
            icon.style.flexShrink = '0';

            const label = document.createElement('span');
            label.id = 'sambas-guard-toast-text';

            toast.appendChild(icon);
            toast.appendChild(label);
            document.body.appendChild(toast);
        }

        const labelEl = document.getElementById('sambas-guard-toast-text');
        if (labelEl) {
            labelEl.textContent = text;
        }

        requestAnimationFrame(function () {
            toast.style.opacity = '1';
            toast.style.transform = 'translateX(-50%) translateY(0)';
        });

        if (toastTimer) {
            clearTimeout(toastTimer);
        }
        toastTimer = setTimeout(function () {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(-50%) translateY(12px)';
        }, 4000);
    }

    global.SambasMapGuard = {
        SAMBAS_BOUNDS: SAMBAS_BOUNDS,
        SAMBAS_CENTER: SAMBAS_CENTER,
        BOUNDS: BOUNDS,
        FALLBACK_BBOX: FALLBACK_BBOX,
        MIN_ZOOM: MIN_ZOOM,
        MAX_ZOOM: MAX_ZOOM,
        BOUNDARY_URL: BOUNDARY_URL,
        getMapOptions: getMapOptions,
        computeResponsiveViewport: computeResponsiveViewport,
        syncResponsiveViewport: syncResponsiveViewport,
        loadBoundary: loadBoundary,
        buildMaskFeature: buildMaskFeature,
        applyMask: applyMask,
        ensureMaskLayerOrder: ensureMaskLayerOrder,
        isPointInSambas: isPointInSambas,
        isPointInSambasAsync: isPointInSambasAsync,
        notifyOutsideSambas: notifyOutsideSambas
    };
})(window);
