    <!-- Sinkronisasi Otomatis Token CSRF agar Sesi Tab Lama Tidak Memunculkan 419 -->
    <script>
    (function () {
        const REFRESH_URL = @json(route('csrf.refresh'));
        let lastRefreshedAt = Date.now();
        let inFlight = false;

        async function syncCsrfToken(force) {
            if (inFlight) return;
            if (!force && (Date.now() - lastRefreshedAt) < 5 * 60 * 1000) return;
            inFlight = true;
            try {
                const res = await fetch(REFRESH_URL, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    cache: 'no-store'
                });
                if (!res.ok) return;
                const data = await res.json();
                if (!data || !data.token) return;
                const meta = document.querySelector('meta[name="csrf-token"]');
                if (meta) meta.setAttribute('content', data.token);
                document.querySelectorAll('input[name="_token"]').forEach(function (input) {
                    input.value = data.token;
                });
                lastRefreshedAt = Date.now();
            } catch (_) {}
            finally {
                inFlight = false;
            }
        }

        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) syncCsrfToken(false);
        });
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) syncCsrfToken(true);
        });
        setInterval(function () {
            if (!document.hidden) syncCsrfToken(false);
        }, 20 * 60 * 1000);
    })();
    </script>
