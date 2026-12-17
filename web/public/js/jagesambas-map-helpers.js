(function (global) {
    'use strict';

    global.jageLastKnownGps = global.jageLastKnownGps || null;

    global.jageStreetViewUrl = function (lat, lng) {
        var nLat = Number(lat);
        var nLng = Number(lng);
        if (!isFinite(nLat) || !isFinite(nLng)) {
            return 'https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=1.362000,109.304000';
        }
        return 'https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=' + nLat.toFixed(6) + ',' + nLng.toFixed(6);
    };

    global.jageGoogleMapsPlaceUrl = function (lat, lng) {
        var nLat = Number(lat);
        var nLng = Number(lng);
        if (!isFinite(nLat) || !isFinite(nLng)) {
            return 'https://www.google.com/maps/search/?api=1&query=1.362000,109.304000';
        }
        return 'https://www.google.com/maps/search/?api=1&query=' + nLat.toFixed(6) + ',' + nLng.toFixed(6);
    };

    global.jageOpenSmartStreetView = function (event, lat, lng) {
        if (event && (event.ctrlKey || event.metaKey || event.shiftKey || event.button === 1)) {
            return true;
        }
        if (event && typeof event.preventDefault === 'function') {
            event.preventDefault();
        }
        var nLat = Number(lat);
        var nLng = Number(lng);
        if (!isFinite(nLat) || !isFinite(nLng)) {
            nLat = 1.362000;
            nLng = 109.304000;
        }
        var fallbackUrl = global.jageStreetViewUrl(nLat, nLng);
        var svWin = null;
        try {
            svWin = global.open('', '_blank');
        } catch (_) {}

        if (!svWin) {
            try {
                global.open(fallbackUrl, '_blank', 'noopener,noreferrer');
            } catch (_) {}
            return false;
        }

        try {
            svWin.opener = null;
            svWin.document.open();
            svWin.document.write(
                '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Membuka Street View 360°...</title>' +
                '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#0F172A;color:#F8FAFC;font-family:system-ui,-apple-system,sans-serif;text-align:center;padding:24px;}' +
                '.card{max-width:360px;padding:20px 24px;border-radius:16px;background:rgba(30,41,59,0.92);border:1px solid rgba(148,163,184,0.25);}' +
                '.title{font-size:15px;font-weight:700;margin-bottom:6px;}.sub{font-size:12px;color:#94A3B8;}</style></head>' +
                '<body><div class="card"><div class="title">Mencari titik jalan Street View 360° terdekat…</div>' +
                '<div class="sub">Menyambungkan koordinat ke ruas jalan agar panorama lebih akurat.</div></div></body></html>'
            );
            svWin.document.close();
        } catch (_) {}

        var targetUrl = fallbackUrl;
        var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
        var timer = controller ? setTimeout(function () { controller.abort(); }, 1800) : null;

        fetch(
            'https://router.project-osrm.org/nearest/v1/driving/' + nLng.toFixed(6) + ',' + nLat.toFixed(6) + '?number=1',
            controller ? { signal: controller.signal } : {}
        )
            .then(function (res) {
                if (!res || !res.ok) return null;
                return res.json();
            })
            .then(function (json) {
                if (json && json.code === 'Ok' && Array.isArray(json.waypoints) && json.waypoints.length > 0) {
                    var wp = json.waypoints[0];
                    if (wp && Array.isArray(wp.location) && wp.location.length >= 2 && Number(wp.distance) <= 1500) {
                        targetUrl = global.jageStreetViewUrl(wp.location[1], wp.location[0]);
                    }
                }
            })
            .catch(function () {})
            .finally(function () {
                if (timer) clearTimeout(timer);
                try {
                    svWin.location.replace(targetUrl);
                } catch (_) {
                    try { svWin.location.href = targetUrl; } catch (__) {}
                }
            });

        return false;
    };

    global.jageGoogleMapsDirUrl = function (destLat, destLng, originLat, originLng) {
        var dLat = Number(destLat);
        var dLng = Number(destLng);
        var destStr = (isFinite(dLat) && isFinite(dLng))
            ? dLat.toFixed(6) + ',' + dLng.toFixed(6)
            : '1.362000,109.304000';
        var url = 'https://www.google.com/maps/dir/?api=1&destination=' + destStr + '&travelmode=driving&dir_action=navigate';
        if (originLat !== null && originLat !== undefined && originLng !== null && originLng !== undefined) {
            var oLat = Number(originLat);
            var oLng = Number(originLng);
            if (isFinite(oLat) && isFinite(oLng)) {
                url += '&origin=' + oLat.toFixed(6) + ',' + oLng.toFixed(6);
            }
        }
        return url;
    };

    global.jageOpenGoogleMapsDirections = function (event, destLat, destLng, explicitOriginLat, explicitOriginLng) {
        if (event && (event.ctrlKey || event.metaKey || event.shiftKey || event.button === 1)) {
            return true;
        }
        if (event && typeof event.preventDefault === 'function') {
            event.preventDefault();
        }
        var dLat = Number(destLat);
        var dLng = Number(destLng);
        if (!isFinite(dLat) || !isFinite(dLng)) {
            dLat = 1.362000;
            dLng = 109.304000;
        }

        if (
            explicitOriginLat !== null && explicitOriginLat !== undefined &&
            explicitOriginLng !== null && explicitOriginLng !== undefined &&
            isFinite(Number(explicitOriginLat)) && isFinite(Number(explicitOriginLng))
        ) {
            try {
                global.open(
                    global.jageGoogleMapsDirUrl(dLat, dLng, Number(explicitOriginLat), Number(explicitOriginLng)),
                    '_blank',
                    'noopener,noreferrer'
                );
            } catch (_) {}
            return false;
        }

        var cached = global.jageLastKnownGps;
        if (
            cached &&
            isFinite(Number(cached.lat)) &&
            isFinite(Number(cached.lng)) &&
            (Date.now() - Number(cached.ts || 0)) < 300000
        ) {
            try {
                global.open(
                    global.jageGoogleMapsDirUrl(dLat, dLng, Number(cached.lat), Number(cached.lng)),
                    '_blank',
                    'noopener,noreferrer'
                );
            } catch (_) {}
            return false;
        }

        var fallbackUrl = global.jageGoogleMapsDirUrl(dLat, dLng);
        var gmWin = null;
        try {
            gmWin = global.open('', '_blank');
        } catch (_) {}

        if (!gmWin) {
            try {
                global.open(fallbackUrl, '_blank', 'noopener,noreferrer');
            } catch (_) {}
            return false;
        }

        try {
            gmWin.opener = null;
            gmWin.document.open();
            gmWin.document.write(
                '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Membuka Navigasi Google Maps...</title>' +
                '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#0F172A;color:#F8FAFC;font-family:system-ui,-apple-system,sans-serif;text-align:center;padding:24px;}' +
                '.card{max-width:360px;padding:20px 24px;border-radius:16px;background:rgba(30,41,59,0.92);border:1px solid rgba(148,163,184,0.25);}' +
                '.title{font-size:15px;font-weight:700;margin-bottom:6px;}.sub{font-size:12px;color:#94A3B8;}</style></head>' +
                '<body><div class="card"><div class="title">Mengambil titik GPS Anda untuk navigasi Google Maps…</div>' +
                '<div class="sub">Menghubungkan lokasi Anda sekarang ke rute posko evakuasi.</div></div></body></html>'
            );
            gmWin.document.close();
        } catch (_) {}

        var navigated = false;
        function go(url) {
            if (navigated) return;
            navigated = true;
            try {
                gmWin.location.replace(url);
            } catch (_) {
                try { gmWin.location.href = url; } catch (__) {}
            }
        }

        var isLocal = typeof location !== 'undefined' && ['localhost', '127.0.0.1'].indexOf(location.hostname) !== -1;
        var canGeo = (typeof window !== 'undefined' && (window.isSecureContext || isLocal)) &&
            typeof navigator !== 'undefined' &&
            !!navigator.geolocation;

        if (!canGeo) {
            go(fallbackUrl);
            return false;
        }

        var safetyTimer = setTimeout(function () {
            go(fallbackUrl);
        }, 3000);

        navigator.geolocation.getCurrentPosition(
            function (pos) {
                clearTimeout(safetyTimer);
                var lat = pos.coords.latitude;
                var lng = pos.coords.longitude;
                global.jageLastKnownGps = { lat: lat, lng: lng, ts: Date.now() };
                go(global.jageGoogleMapsDirUrl(dLat, dLng, lat, lng));
            },
            function () {
                clearTimeout(safetyTimer);
                go(fallbackUrl);
            },
            { enableHighAccuracy: true, timeout: 2500, maximumAge: 60000 }
        );

        return false;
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

    /**
     * Memfokuskan kamera peta agar menampilkan seluruh poligon batas desa secara utuh (fitBounds),
     * dengan fallback flyTo ke pusat desa bila GeoJSON belum dimuat.
     */
    global.jageFitVillagePolygon = function (map, geojson, codeAdm4, fallbackCenter, opts) {
        if (!map) return false;
        opts = opts || {};
        var targetAdm4 = String(codeAdm4 || '').trim();
        var padding = typeof opts.padding === 'number' ? opts.padding : 48;
        var maxZoom = typeof opts.maxZoom === 'number' ? opts.maxZoom : 14.5;
        var duration = typeof opts.duration === 'number' ? opts.duration : 700;
        var fallbackZoom = typeof opts.fallbackZoom === 'number' ? opts.fallbackZoom : 13;

        if (targetAdm4 && geojson && Array.isArray(geojson.features)) {
            var feat = null;
            for (var i = 0; i < geojson.features.length; i++) {
                var f = geojson.features[i];
                if (f && f.properties && String(f.properties.code_adm4 || '').trim() === targetAdm4) {
                    feat = f;
                    break;
                }
            }
            if (feat && feat.geometry && feat.geometry.coordinates) {
                var minLng = Infinity, minLat = Infinity, maxLng = -Infinity, maxLat = -Infinity;
                var scan = function (node) {
                    if (!Array.isArray(node) || node.length === 0) return;
                    if (typeof node[0] === 'number' && typeof node[1] === 'number') {
                        if (node[0] < minLng) minLng = node[0];
                        if (node[0] > maxLng) maxLng = node[0];
                        if (node[1] < minLat) minLat = node[1];
                        if (node[1] > maxLat) maxLat = node[1];
                    } else {
                        for (var j = 0; j < node.length; j++) scan(node[j]);
                    }
                };
                scan(feat.geometry.coordinates);
                if (isFinite(minLng) && isFinite(minLat) && isFinite(maxLng) && isFinite(maxLat) && typeof map.fitBounds === 'function') {
                    map.fitBounds([[minLng, minLat], [maxLng, maxLat]], {
                        padding: padding,
                        maxZoom: maxZoom,
                        duration: duration
                    });
                    return true;
                }
            }
        }

        if (Array.isArray(fallbackCenter) && fallbackCenter.length >= 2 && typeof map.flyTo === 'function') {
            map.flyTo({ center: fallbackCenter, zoom: fallbackZoom, speed: 1.2 });
        }
        return false;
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

    function closeAllDropdownMenus(exceptId) {
        if (typeof document === 'undefined') return;
        document.querySelectorAll('[data-jage-dropdown-menu]').forEach(function (menu) {
            if (!exceptId || menu.id !== exceptId) {
                menu.classList.add('hidden');
            }
        });
        document.querySelectorAll('[data-jage-dropdown-trigger]').forEach(function (btn) {
            btn.setAttribute('aria-expanded', 'false');
        });
    }

    global.jageToggleDropdown = function (menuId, btnEl) {
        if (typeof document === 'undefined') return;
        var target = document.getElementById(menuId);
        if (!target) return;
        var willOpen = target.classList.contains('hidden');
        closeAllDropdownMenus(menuId);
        target.classList.toggle('hidden', !willOpen);
        if (btnEl && btnEl.setAttribute) {
            btnEl.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        }
    };

    if (typeof document !== 'undefined' && !global.__jageDelegatedHandlersAttached) {
        global.__jageDelegatedHandlersAttached = true;
        document.addEventListener('click', function (ev) {
            var dirAnchor = ev.target && ev.target.closest ? ev.target.closest('a[href*="google.com/maps/dir"]') : null;
            if (dirAnchor) {
                var dirHref = dirAnchor.getAttribute('href') || '';
                var dm = dirHref.match(/[?&]destination=([-0-9.]+),([-0-9.]+)/);
                if (dm) {
                    var om = dirHref.match(/[?&]origin=([-0-9.]+),([-0-9.]+)/);
                    global.jageOpenGoogleMapsDirections(
                        ev,
                        parseFloat(dm[1]),
                        parseFloat(dm[2]),
                        om ? parseFloat(om[1]) : null,
                        om ? parseFloat(om[2]) : null
                    );
                }
                return;
            }
            var svAnchor = ev.target && ev.target.closest ? ev.target.closest('a[href*="map_action=pano"]') : null;
            if (svAnchor) {
                var href = svAnchor.getAttribute('href') || '';
                var m = href.match(/viewpoint=([-0-9.]+),([-0-9.]+)/);
                if (m) {
                    global.jageOpenSmartStreetView(ev, parseFloat(m[1]), parseFloat(m[2]));
                }
                return;
            }
            var trigger = ev.target && ev.target.closest ? ev.target.closest('[data-jage-dropdown-trigger]') : null;
            if (trigger) return;
            var insideMenu = ev.target && ev.target.closest ? ev.target.closest('[data-jage-dropdown-menu]') : null;
            if (!insideMenu) {
                closeAllDropdownMenus(null);
            }
        });
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape') {
                closeAllDropdownMenus(null);
            }
        });
    }

    function haversineMeters(lat1, lng1, lat2, lng2) {
        var toRad = Math.PI / 180;
        var dLat = (lat2 - lat1) * toRad;
        var dLng = (lng2 - lng1) * toRad;
        var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(lat1 * toRad) * Math.cos(lat2 * toRad) *
            Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return 6371000 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    global.jageCreateGpsMarkerElement = function (opts) {
        opts = opts || {};
        var coreColor = String(opts.color || '#2563EB');
        var ringColor = String(opts.ringColor || '#38BDF8');
        var label = opts.label !== undefined ? String(opts.label) : 'Lokasi Anda';
        var showLabel = opts.showLabel !== false && label !== '';

        var el = document.createElement('div');
        el.className = 'jage-gps-marker-root';
        el.style.width = '28px';
        el.style.height = '28px';
        el.style.cursor = 'pointer';
        el.style.zIndex = '20';

        var labelHtml = showLabel
            ? '<span style="position:absolute;bottom:30px;left:50%;transform:translateX(-50%);white-space:nowrap;padding:2px 8px;border-radius:9999px;background:rgba(15,23,42,0.88);color:#FFFFFF;font-size:10.5px;font-weight:700;letter-spacing:0.01em;border:1px solid rgba(255,255,255,0.65);box-shadow:0 2px 8px rgba(0,0,0,0.35);pointer-events:none;">📍 ' + escapeRiverHtml(label) + '</span>'
            : '';

        el.innerHTML =
            '<div style="position:relative;width:100%;height:100%;display:flex;align-items:center;justify-content:center;">' +
                '<span class="animate-ping" style="position:absolute;inset:0;border-radius:9999px;background:' + escapeRiverHtml(ringColor) + ';opacity:0.55;"></span>' +
                '<span style="position:absolute;inset:2px;border-radius:9999px;background:' + escapeRiverHtml(ringColor) + ';opacity:0.25;"></span>' +
                '<span style="position:relative;width:16px;height:16px;border-radius:9999px;background:' + escapeRiverHtml(coreColor) + ';border:3px solid #FFFFFF;box-shadow:0 2px 8px rgba(15,23,42,0.55);"></span>' +
                labelHtml +
            '</div>';

        return el;
    };

    global.jageFormatGeoError = function (err) {
        if (!err) return 'Tidak dapat mendeteksi lokasi GPS.';
        if (err.code === err.PERMISSION_DENIED) {
            return 'Izin akses lokasi ditolak browser. Aktifkan izin lokasi di pengaturan peramban Anda.';
        }
        if (err.code === err.POSITION_UNAVAILABLE) {
            return 'Sinyal lokasi GPS tidak tersedia saat ini (pastikan GPS perangkat aktif).';
        }
        if (err.code === err.TIMEOUT) {
            return 'Waktu deteksi lokasi GPS habis.';
        }
        return 'Tidak dapat mendeteksi lokasi GPS.';
    };

    global.jageRequestAccurateGeo = function () {
        return new Promise(function (resolve, reject) {
            if (typeof navigator === 'undefined' || !navigator.geolocation) {
                reject(new Error('Geolocation tidak didukung browser.'));
                return;
            }
            navigator.geolocation.getCurrentPosition(
                resolve,
                function (err) {
                    if (err && err.code === err.PERMISSION_DENIED) {
                        reject(err);
                        return;
                    }
                    navigator.geolocation.getCurrentPosition(
                        resolve,
                        reject,
                        { enableHighAccuracy: false, timeout: 5000, maximumAge: 30000 }
                    );
                },
                { enableHighAccuracy: true, timeout: 6000, maximumAge: 5000 }
            );
        });
    };

    global.jageCreateLiveGpsController = function (opts) {
        opts = opts || {};
        var map = opts.map;
        var btnLocateId = opts.btnLocateId;
        var btnWatchId = opts.btnWatchId;
        var bannerId = opts.bannerId;
        var bannerTextId = opts.bannerTextId;
        var accentColor = opts.accentColor || '#0284C7';
        var watchIdleLabel = opts.watchIdleLabel || 'Lacak Live';
        var watchActiveLabel = opts.watchActiveLabel || 'Live Aktif (Stop)';
        var showBannerOnSilent = opts.showBannerOnSilent !== false;
        var gpsMarker = null;
        var watchId = null;
        var watchNeedsZoom = false;
        var locateInFlight = false;
        var lastDetectedLat = null;
        var lastDetectedLng = null;
        var lastDetectedLabel = '';

        function showBanner(msg) {
            if (typeof document === 'undefined') return;
            var banner = bannerId ? document.getElementById(bannerId) : null;
            var textEl = bannerTextId ? document.getElementById(bannerTextId) : null;
            if (textEl) textEl.textContent = msg;
            if (banner) banner.classList.remove('hidden');
        }

        function setWatchVisual(isActive) {
            if (typeof document === 'undefined' || !btnWatchId) return;
            var btn = document.getElementById(btnWatchId);
            if (!btn) return;
            var lbl = btn.querySelector('[data-gps-watch-label]');
            if (lbl) {
                lbl.textContent = isActive ? watchActiveLabel : watchIdleLabel;
            } else {
                btn.textContent = isActive ? watchActiveLabel : watchIdleLabel;
            }
            btn.classList.toggle('bg-emerald-600', isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('bg-sky-100', !isActive);
            btn.classList.toggle('text-sky-800', !isActive);
        }

        function checkEnvironment() {
            var isLocal = typeof location !== 'undefined' && ['localhost', '127.0.0.1'].indexOf(location.hostname) !== -1;
            if (typeof window !== 'undefined' && !window.isSecureContext && !isLocal) {
                showBanner('GPS browser HP membutuhkan HTTPS atau localhost untuk membaca lokasi real-time.');
                return false;
            }
            if (typeof navigator === 'undefined' || !navigator.geolocation) {
                showBanner('Browser Anda tidak mendukung layanan geolokasi GPS.');
                return false;
            }
            return true;
        }

        function upsertMarker(lng, lat, popupHtml) {
            if (!map || typeof maplibregl === 'undefined') return;
            if (!gpsMarker) {
                var el = global.jageCreateGpsMarkerElement({
                    color: accentColor || '#2563EB',
                    ringColor: '#38BDF8',
                    label: opts.markerLabel || 'Lokasi Anda'
                });
                gpsMarker = new maplibregl.Marker({ element: el, anchor: 'center' }).setLngLat([lng, lat]).addTo(map);
            } else {
                gpsMarker.setLngLat([lng, lat]);
            }
            if (popupHtml) {
                var existingPopup = gpsMarker.getPopup();
                if (existingPopup) {
                    existingPopup.setHTML(popupHtml);
                } else {
                    gpsMarker.setPopup(new maplibregl.Popup({ offset: 15 }).setHTML(popupHtml));
                }
            }
        }

        function buildPopupHtml(lat, lng, label) {
            var gmUrl = global.jageGoogleMapsPlaceUrl(lat, lng);
            var sub = label
                ? '<span>' + escapeRiverHtml(label) + '</span><br>'
                : '';
            return '<div style="font-size:11.5px;line-height:1.45;color:#0F172A;max-width:235px;">' +
                '<strong>📍 Lokasi GPS Live</strong><br>' +
                sub +
                '<span style="font-family:monospace;font-size:10.5px;color:#0284C7;">' + lat.toFixed(5) + ', ' + lng.toFixed(5) + '</span>' +
                '<div style="display:flex;gap:5px;flex-wrap:wrap;margin-top:6px;">' +
                '<a href="' + gmUrl + '" target="_blank" rel="noopener noreferrer" style="padding:3px 8px;border-radius:8px;background:#0F766E;color:#fff;font-weight:700;font-size:10.5px;text-decoration:none;">📍 Google Maps &amp; 360° ↗</a>' +
                '</div></div>';
        }

        async function handleCoordinates(lat, lng, isWatchUpdate, isSilent, accuracy) {
            var inside = true;
            if (typeof SambasMapGuard !== 'undefined' && typeof SambasMapGuard.isPointInSambasAsync === 'function') {
                try {
                    inside = await SambasMapGuard.isPointInSambasAsync(lng, lat);
                } catch (_) {
                    inside = true;
                }
            }
            if (!inside) {
                if (!isSilent || showBannerOnSilent) {
                    showBanner('Lokasi GPS Anda di luar Kab. Sambas (' + lat.toFixed(5) + ', ' + lng.toFixed(5) + ') — peta tetap berfokus di Kab. Sambas.');
                }
                if (!isSilent && !isWatchUpdate && typeof SambasMapGuard !== 'undefined' && typeof SambasMapGuard.notifyOutsideSambas === 'function') {
                    SambasMapGuard.notifyOutsideSambas('Lokasi GPS Anda terdeteksi di luar wilayah Kabupaten Sambas. Peta tetap berfokus di Kab. Sambas.');
                }
                return;
            }

            global.jageLastKnownGps = { lat: lat, lng: lng, ts: Date.now() };

            var movedEnough = lastDetectedLat === null || lastDetectedLng === null ||
                haversineMeters(lastDetectedLat, lastDetectedLng, lat, lng) > 50;

            if (!isWatchUpdate || movedEnough) {
                lastDetectedLat = lat;
                lastDetectedLng = lng;
                try {
                    var res = await fetch('/api/spatial/detect-village?lat=' + encodeURIComponent(lat) + '&lng=' + encodeURIComponent(lng));
                    var info = await res.json();
                    if (res.ok && info && info.found) {
                        lastDetectedLabel = 'Desa ' + info.village_name + ', Kec. ' + info.district_name;
                    } else {
                        lastDetectedLabel = '';
                    }
                } catch (_) {
                    // Pertahankan label terakhir jika pemeriksaan jaringan gagal
                }
            }

            var accNum = Number(accuracy);
            var accNote = (isFinite(accNum) && accNum > 0 && accNum <= 500) ? ' (±' + Math.round(accNum) + 'm)' : '';
            var bannerMsg = lastDetectedLabel
                ? '📍 Lokasi Live: ' + lastDetectedLabel + ' (' + lat.toFixed(5) + ', ' + lng.toFixed(5) + ')' + accNote
                : '📍 Lokasi Live: ' + lat.toFixed(5) + ', ' + lng.toFixed(5) + accNote;
            if (!isSilent || showBannerOnSilent) {
                showBanner(bannerMsg);
            }
            upsertMarker(lng, lat, buildPopupHtml(lat, lng, lastDetectedLabel));

            if (map && !isSilent) {
                if (isWatchUpdate) {
                    var curZoom = typeof map.getZoom === 'function' ? map.getZoom() : 14;
                    if (watchNeedsZoom || curZoom < 13.5) {
                        watchNeedsZoom = false;
                        map.flyTo({ center: [lng, lat], zoom: Math.max(curZoom, 14), speed: 1.2 });
                    } else {
                        map.panTo([lng, lat]);
                    }
                } else {
                    map.flyTo({ center: [lng, lat], zoom: 14, speed: 1.2 });
                    if (typeof map.once === 'function') {
                        map.once('moveend', function () {
                            if (gpsMarker && !gpsMarker.getPopup()?.isOpen()) {
                                gpsMarker.togglePopup();
                            }
                        });
                    } else if (gpsMarker && !gpsMarker.getPopup()?.isOpen()) {
                        gpsMarker.togglePopup();
                    }
                }
            }
        }

        function formatGeoError(err) {
            return global.jageFormatGeoError(err);
        }

        function locateOnce() {
            if (locateInFlight || !checkEnvironment()) return;
            locateInFlight = true;
            var btn = btnLocateId && typeof document !== 'undefined' ? document.getElementById(btnLocateId) : null;
            if (btn) btn.classList.add('animate-pulse');
            showBanner('Mendeteksi lokasi GPS Anda...');
            global.jageRequestAccurateGeo().then(
                function (pos) {
                    locateInFlight = false;
                    if (btn) btn.classList.remove('animate-pulse');
                    handleCoordinates(pos.coords.latitude, pos.coords.longitude, false, false, pos.coords.accuracy);
                },
                function (err) {
                    locateInFlight = false;
                    if (btn) btn.classList.remove('animate-pulse');
                    showBanner(formatGeoError(err));
                }
            );
        }

        function stopWatch(hideBanner) {
            if (watchId !== null && typeof navigator !== 'undefined' && navigator.geolocation) {
                navigator.geolocation.clearWatch(watchId);
                watchId = null;
            }
            watchNeedsZoom = false;
            setWatchVisual(false);
            if (hideBanner && typeof document !== 'undefined' && bannerId) {
                var banner = document.getElementById(bannerId);
                if (banner) banner.classList.add('hidden');
            }
        }

        function toggleWatch() {
            if (watchId !== null) {
                stopWatch(false);
                return;
            }
            if (!checkEnvironment()) return;
            watchNeedsZoom = true;
            setWatchVisual(true);
            showBanner('📡 Mengaktifkan pelacakan GPS real-time...');
            watchId = navigator.geolocation.watchPosition(
                function (pos) {
                    handleCoordinates(pos.coords.latitude, pos.coords.longitude, true, false, pos.coords.accuracy);
                },
                function (err) {
                    stopWatch(false);
                    showBanner(formatGeoError(err));
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 3000 }
            );
        }

        function autoLocateSilent() {
            var isLocal = typeof location !== 'undefined' && ['localhost', '127.0.0.1'].indexOf(location.hostname) !== -1;
            var canGeo = (typeof window !== 'undefined' && (window.isSecureContext || isLocal)) &&
                typeof navigator !== 'undefined' &&
                !!navigator.geolocation;
            if (!canGeo) return;
            global.jageRequestAccurateGeo().then(
                function (pos) {
                    handleCoordinates(pos.coords.latitude, pos.coords.longitude, false, true, pos.coords.accuracy);
                },
                function () {}
            );
        }

        return {
            locateOnce: locateOnce,
            toggleWatch: toggleWatch,
            stopWatch: stopWatch,
            autoLocateSilent: autoLocateSilent
        };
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
