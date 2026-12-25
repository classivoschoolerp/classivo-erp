<script>
document.addEventListener('alpine:init', () => {
    window.Alpine.data('transportMap', (cfg) => ({
        map: null,
        layer: null,

        async init() {
            await this.loadLeaflet();
            const L = window.L;
            this.map = L.map(this.$refs.canvas);
            L.tileLayer(cfg.tile, { attribution: cfg.attribution, maxZoom: 19 }).addTo(this.map);
            this.layer = L.layerGroup().addTo(this.map);
            this.draw(cfg.stops, cfg.positions, true);
            window.addEventListener('transport-positions', (e) => this.draw(cfg.stops, e.detail.positions ?? [], false));
        },

        loadLeaflet() {
            if (window.L) { return Promise.resolve(); }
            return new Promise((resolve, reject) => {
                const css = document.createElement('link');
                css.rel = 'stylesheet';
                css.href = cfg.css;
                document.head.appendChild(css);
                const js = document.createElement('script');
                js.src = cfg.js;
                js.onload = resolve;
                js.onerror = reject;
                document.head.appendChild(js);
            });
        },

        label(text) {
            const el = document.createElement('span');
            el.textContent = text; // text node: no HTML injection from vehicle or stop names
            return el;
        },

        draw(stops, positions, fit) {
            const L = window.L;
            this.layer.clearLayers();
            const points = [];
            const colours = { online: '#16a34a', stale: '#d97706', offline: '#6b7280' };

            (stops || []).forEach((s) => {
                points.push([s.lat, s.lng]);
                L.circleMarker([s.lat, s.lng], { radius: s.mine ? 8 : 5, color: s.mine ? '#2563eb' : '#64748b', fillOpacity: 0.8 })
                    .bindTooltip(this.label(s.name)).addTo(this.layer);
            });
            if (stops && stops.length > 1) {
                L.polyline(stops.map((s) => [s.lat, s.lng]), { color: '#94a3b8', weight: 3, dashArray: '6 6' }).addTo(this.layer);
            }

            (positions || []).forEach((p) => {
                points.push([p.lat, p.lng]);
                L.circleMarker([p.lat, p.lng], { radius: 10, color: colours[p.status] || '#6b7280', fillOpacity: 0.9 })
                    .bindTooltip(this.label(p.label || ''), { permanent: true, direction: 'top' }).addTo(this.layer);
            });

            if (fit) {
                if (points.length > 1) { this.map.fitBounds(points, { padding: [30, 30] }); }
                else if (points.length === 1) { this.map.setView(points[0], 14); }
                else { this.map.setView([20, 0], 2); }
            }
        },
    }));
});
</script>
