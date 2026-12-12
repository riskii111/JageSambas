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

    /**
     * Posisi cerdas otomatis untuk semua MapLibre Popup (desktop & mobile):
     * memilih sisi paling luang (atas / bawah / kiri / kanan) dan pan halus bila masih mepet tepi
     * sehingga pop-up tidak pernah terpotong tepi peta.
     */
    function jageSmartPositionPopup(popup, map) {
        if (!popup || !map || typeof popup.getElement !== 'function' || typeof popup.getLngLat !== 'function') return;
        var opts = popup.options || {};
        // Jangan geser peta untuk popup hover ringan (tanpa tombol tutup)
        if (opts.closeButton === false) return;

        var el = popup.getElement();
        var lngLat = popup.getLngLat();
        var container = typeof map.getContainer === 'function' ? map.getContainer() : null;
        if (!el || !lngLat || !container) return;

        var cRect = container.getBoundingClientRect();
        var mapW = cRect.width;
        var mapH = cRect.height;
        if (!mapW || !mapH) return;

        var pRect = el.getBoundingClientRect();
        var popW = pRect.width || 240;
        var popH = pRect.height || 180;
        var pt = map.project(lngLat);
        var gap = 22;
        var pad = 12;

        // Evaluasi 4 sisi utama: bottom (tampil di atas pin), top (di bawah pin), left (di kanan pin), right (di kiri pin)
        var candidates = [
            {
                anchor: 'bottom',
                left: pt.x - popW / 2 - pad,
                right: mapW - (pt.x + popW / 2) - pad,
                top: pt.y - gap - popH - pad,
                bottom: mapH - (pt.y - gap) - pad
            },
            {
                anchor: 'top',
                left: pt.x - popW / 2 - pad,
                right: mapW - (pt.x + popW / 2) - pad,
                top: pt.y + gap - pad,
                bottom: mapH - (pt.y + gap + popH) - pad
            },
            {
                anchor: 'left',
                left: pt.x + gap - pad,
                right: mapW - (pt.x + gap + popW) - pad,
                top: pt.y - popH / 2 - pad,
                bottom: mapH - (pt.y + popH / 2) - pad
            },
            {
                anchor: 'right',
                left: pt.x - gap - popW - pad,
                right: mapW - (pt.x - gap) - pad,
                top: pt.y - popH / 2 - pad,
                bottom: mapH - (pt.y + popH / 2) - pad
            }
        ];

        var best = candidates[0];
        var bestOverflow = Infinity;
        var bestMinClear = -Infinity;

        candidates.forEach(function (c) {
            var overflow = Math.max(0, -c.left) + Math.max(0, -c.right) + Math.max(0, -c.top) + Math.max(0, -c.bottom);
            var minClear = Math.min(c.left, c.right, c.top, c.bottom);
            if (overflow < bestOverflow - 1 || (Math.abs(overflow - bestOverflow) <= 1 && minClear > bestMinClear)) {
                bestOverflow = overflow;
                bestMinClear = minClear;
                best = c;
            }
        });

        if (!popup.__jageOrigAnchorSaved) {
            popup.__jageOrigAnchorSaved = true;
            popup.__jageOrigAnchor = opts.anchor;
            popup.on('close', function () {
                if (popup.options) {
                    popup.options.anchor = popup.__jageOrigAnchor;
                }
            });
        }

        popup.options.anchor = best.anchor;
        if (typeof popup._update === 'function') {
            popup._update();
        }

        // Bila di layar sempit/pojok peta masih sedikit keluar batas, geser peta halus agar 100% terlihat
        requestAnimationFrame(function () {
            if (!popup.isOpen || !popup.isOpen()) return;
            var curEl = popup.getElement();
            if (!curEl) return;
            var curRect = curEl.getBoundingClientRect();
            var curMapRect = container.getBoundingClientRect();
            var panX = 0;
            var panY = 0;

            if (curRect.left < curMapRect.left + pad) {
                panX = curRect.left - (curMapRect.left + pad);
            } else if (curRect.right > curMapRect.right - pad) {
                panX = curRect.right - (curMapRect.right - pad);
            }

            if (curRect.top < curMapRect.top + pad) {
                panY = curRect.top - (curMapRect.top + pad);
            } else if (curRect.bottom > curMapRect.bottom - pad) {
                panY = curRect.bottom - (curMapRect.bottom - pad);
            }

            if ((Math.abs(panX) > 2 || Math.abs(panY) > 2) && typeof map.panBy === 'function') {
                map.panBy([panX, panY], { duration: 220 });
            }
        });
    }

    function installSmartPopups() {
        if (typeof global.maplibregl === 'undefined' || !global.maplibregl.Popup) return;
        var proto = global.maplibregl.Popup.prototype;
        if (proto.__jageSmartFitPatched) return;
        proto.__jageSmartFitPatched = true;

        var origAddTo = proto.addTo;
        proto.addTo = function (map) {
            var self = this;
            var isClickPopup = !self.options || self.options.closeButton !== false;
            if (isClickPopup && map) {
                if (map.__jageActiveClickPopup && map.__jageActiveClickPopup !== self) {
                    try {
                        map.__jageActiveClickPopup.remove();
                    } catch (_) {}
                }
                map.__jageActiveClickPopup = self;
                if (!self.__jageSingleGuardBound) {
                    self.__jageSingleGuardBound = true;
                    self.on('close', function () {
                        if (map.__jageActiveClickPopup === self) {
                            map.__jageActiveClickPopup = null;
                        }
                    });
                }
            }
            var res = origAddTo.call(this, map);
            if (isClickPopup) {
                requestAnimationFrame(function () {
                    jageSmartPositionPopup(self, map);
                });
            }
            return res;
        };
    }

    global.jageInstallSmartPopups = installSmartPopups;
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', installSmartPopups);
    } else {
        installSmartPopups();
    }
})(window);
