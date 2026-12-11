(function (global) {
    'use strict';

    global.jageStreetViewUrl = function (lat, lng) {
        var nLat = Number(lat);
        var nLng = Number(lng);
        if (!isFinite(nLat) || !isFinite(nLng)) {
            return 'https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=1.362000,109.304000';
        }
        return 'https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=' + nLat.toFixed(6) + ',' + nLng.toFixed(6);
    };

    global.jageGoogleMapsDirUrl = function (destLat, destLng, originLat, originLng) {
        var dLat = Number(destLat);
        var dLng = Number(destLng);
        var destStr = (isFinite(dLat) && isFinite(dLng))
            ? dLat.toFixed(6) + ',' + dLng.toFixed(6)
            : '1.362000,109.304000';
        var url = 'https://www.google.com/maps/dir/?api=1&destination=' + destStr + '&travelmode=driving';
        if (originLat !== null && originLat !== undefined && originLng !== null && originLng !== undefined) {
            var oLat = Number(originLat);
            var oLng = Number(originLng);
            if (isFinite(oLat) && isFinite(oLng)) {
                url += '&origin=' + oLat.toFixed(6) + ',' + oLng.toFixed(6);
            }
        }
        return url;
    };

    global.jageSatelliteSourceConfig = function () {
        return {
            type: 'raster',
            tiles: [
                'https://mt0.google.com/vt/lyrs=y&x={x}&y={y}&z={z}',
                'https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}',
                'https://mt2.google.com/vt/lyrs=y&x={x}&y={y}&z={z}',
                'https://mt3.google.com/vt/lyrs=y&x={x}&y={y}&z={z}'
            ],
            tileSize: 256,
            maxzoom: 20,
            attribution: '&copy; Google Satellite Hybrid'
        };
    };

    global.jageFloodCategoryLabel = function (histCount) {
        var n = Number(histCount || 0);
        if (n >= 5) {
            return 'Langganan / Kronis (' + n + ' thn · &ge;5 thn)';
        }
        if (n >= 3) {
            return 'Sering Banjir (' + n + ' thn · 3–4 thn)';
        }
        if (n >= 1) {
            return 'Pernah Banjir (' + n + ' thn · 1–2 thn)';
        }
        return 'Belum Tercatat Banjir (0 thn)';
    };

    function createPinImageData(fillColor) {
        var w = 48;
        var h = 60;
        var canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        var ctx = canvas.getContext('2d');

        // Bayangan oval di dasar pin
        ctx.save();
        ctx.beginPath();
        ctx.ellipse(24, 53.5, 11.5, 4.2, 0, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(15, 23, 42, 0.38)';
        ctx.fill();
        ctx.restore();

        // Bentuk siluet pin lokasi (teardrop) dengan tepi putih tebal
        var cx = 24;
        var cy = 20.5;
        var r = 14.5;

        ctx.save();
        ctx.beginPath();
        ctx.arc(cx, cy, r, Math.PI * 0.78, Math.PI * 0.22, false);
        ctx.quadraticCurveTo(cx + r * 0.92, cy + 16.5, cx, 53);
        ctx.quadraticCurveTo(cx - r * 0.92, cy + 16.5, cx + Math.cos(Math.PI * 0.78) * r, cy + Math.sin(Math.PI * 0.78) * r);
        ctx.closePath();

        ctx.lineJoin = 'round';
        ctx.lineWidth = 3.2;
        ctx.strokeStyle = '#FFFFFF';
        ctx.stroke();

        ctx.fillStyle = fillColor;
        ctx.fill();
        ctx.restore();

        // Lubang putih di tengah pin (menyerupai ikon referensi)
        ctx.save();
        ctx.beginPath();
        ctx.arc(cx, cy, 5.8, 0, Math.PI * 2);
        ctx.fillStyle = '#FFFFFF';
        ctx.fill();
        ctx.lineWidth = 1.0;
        ctx.strokeStyle = 'rgba(15, 23, 42, 0.18)';
        ctx.stroke();
        ctx.restore();

        var imgData = ctx.getImageData(0, 0, w, h);
        return {
            width: w,
            height: h,
            data: new Uint8Array(imgData.data.buffer)
        };
    }

    global.registerJageFloodPinIcons = function (map) {
        if (!map || typeof map.addImage !== 'function') return;
        var defs = [
            { id: 'jage-pin-kronis', color: '#DC2626' },
            { id: 'jage-pin-sering', color: '#EA580C' },
            { id: 'jage-pin-pernah', color: '#EAB308' }
        ];
        defs.forEach(function (item) {
            if (typeof map.hasImage === 'function' && map.hasImage(item.id)) return;
            try {
                map.addImage(item.id, createPinImageData(item.color), { pixelRatio: 2 });
            } catch (e) {
                console.warn('Gagal mendaftarkan ikon pin banjir:', item.id, e);
            }
        });
    };

    global.jageFloodPinLayerSpec = function (layerId, sourceId, visible) {
        return {
            id: layerId,
            type: 'symbol',
            source: sourceId,
            layout: {
                visibility: visible ? 'visible' : 'none',
                'icon-image': [
                    'step',
                    ['coalesce', ['get', 'hist_count'], 1],
                    'jage-pin-pernah',
                    3, 'jage-pin-sering',
                    5, 'jage-pin-kronis'
                ],
                'icon-size': [
                    'interpolate',
                    ['linear'],
                    ['zoom'],
                    9, ['case', ['>=', ['coalesce', ['get', 'hist_count'], 1], 5], 0.92, 0.72],
                    12, ['case', ['>=', ['coalesce', ['get', 'hist_count'], 1], 5], 1.15, 0.92],
                    16, ['case', ['>=', ['coalesce', ['get', 'hist_count'], 1], 5], 1.38, 1.12]
                ],
                'icon-anchor': 'bottom',
                'icon-allow-overlap': true,
                'icon-ignore-placement': true
            }
        };
    };

    function escapeRiverHtml(val) {
        return String(val === undefined || val === null ? '' : val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    global.jageAddOsmRiverLayers = function (map, sourceId, layerPrefix, riverGj) {
        if (!map || !riverGj) return;
        if (!map.getSource(sourceId)) {
            map.addSource(sourceId, { type: 'geojson', data: riverGj });
        }

        var casingId = layerPrefix + '-casing';
        var mainId = layerPrefix + '-main';

        if (!map.getLayer(casingId)) {
            map.addLayer({
                id: casingId,
                type: 'line',
                source: sourceId,
                filter: ['==', ['get', 'waterway'], 'river'],
                layout: {
                    'line-cap': 'round',
                    'line-join': 'round'
                },
                paint: {
                    'line-color': '#FFFFFF',
                    'line-width': ['interpolate', ['linear'], ['zoom'], 9, 3.0, 13, 4.6, 17, 6.2],
                    'line-opacity': 0.45
                }
            });
        }

        if (!map.getLayer(mainId)) {
            map.addLayer({
                id: mainId,
                type: 'line',
                source: sourceId,
                filter: ['in', ['get', 'waterway'], ['literal', ['river', 'stream']]],
                layout: {
                    'line-cap': 'round',
                    'line-join': 'round'
                },
                paint: {
                    'line-color': ['match', ['get', 'waterway'], 'river', '#0284C7', '#38BDF8'],
                    'line-width': [
                        'interpolate',
                        ['linear'],
                        ['zoom'],
                        9, ['match', ['get', 'waterway'], 'river', 1.8, 0.9],
                        13, ['match', ['get', 'waterway'], 'river', 3.0, 1.6],
                        17, ['match', ['get', 'waterway'], 'river', 4.4, 2.4]
                    ],
                    'line-opacity': ['match', ['get', 'waterway'], 'river', 0.92, 0.80]
                }
            });
        }

        if (typeof maplibregl !== 'undefined' && !map['__jageRiverHover_' + mainId]) {
            map['__jageRiverHover_' + mainId] = true;
            var riverPopup = new maplibregl.Popup({ closeButton: false, closeOnClick: false, offset: 8 });
            map.on('mousemove', mainId, function (e) {
                var f = e.features && e.features[0];
                if (!f || !f.properties || !f.properties.name) {
                    riverPopup.remove();
                    return;
                }
                var wtLabel = f.properties.waterway === 'river' ? 'Sungai Utama (OSM)' : 'Anak Sungai (OSM)';
                riverPopup
                    .setLngLat(e.lngLat)
                    .setHTML(
                        '<div style="font-size:11px;font-weight:700;color:#0F2A1D;">' +
                        escapeRiverHtml(f.properties.name) +
                        '<br><span style="font-weight:500;color:#0284C7;">' + wtLabel + '</span></div>'
                    )
                    .addTo(map);
            });
            map.on('mouseleave', mainId, function () {
                riverPopup.remove();
            });
        }
    };

    global.jageSetRiverLayersVisibility = function (map, layerPrefix, visible) {
        if (!map) return;
        var vis = visible ? 'visible' : 'none';
        [layerPrefix + '-casing', layerPrefix + '-main'].forEach(function (id) {
            if (map.getLayer(id)) {
                map.setLayoutProperty(id, 'visibility', vis);
            }
        });
    };
})(window);
