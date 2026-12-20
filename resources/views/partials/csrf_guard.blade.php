<script>
(function() {
    /**
     * Universal Dynamic CSRF & Session Lifecycle Guard
     * Automatically keeps CSRF tokens fresh, handles browser back/forward navigation (bfcache),
     * and recovers from idle tab expiration without cross-portal session pollution.
     */
    function refreshCsrfSession() {
        fetch('{{ route("csrf.token") }}', {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(function(response) {
            if (response.ok) {
                return response.json();
            }
            return null;
        })
        .then(function(data) {
            if (!data || !data.csrf_token) return;

            // 1. Update CSRF meta tag
            const meta = document.querySelector('meta[name="csrf-token"]');
            if (meta) {
                meta.setAttribute('content', data.csrf_token);
            }

            // 2. Update all hidden CSRF token inputs across all forms
            const tokenInputs = document.querySelectorAll('input[name="_token"]');
            tokenInputs.forEach(function(input) {
                input.value = data.csrf_token;
            });
        })
        .catch(function(e) {
            // Silently ignore temporary network latency
        });
    }

    // Trigger 1: When page is restored from bfcache (Back/Forward navigation)
    window.addEventListener('pageshow', function(event) {
        if (event.persisted) {
            refreshCsrfSession();
        }
    });

    // Trigger 2: When user returns to an inactive/background tab
    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'visible') {
            refreshCsrfSession();
        }
    });

    // Trigger 3: Before submitting any form, ensure token matches latest meta token
    document.addEventListener('submit', function(e) {
        const form = e.target;
        if (form && form.method && form.method.toUpperCase() === 'POST') {
            const meta = document.querySelector('meta[name="csrf-token"]');
            const tokenInput = form.querySelector('input[name="_token"]');
            if (meta && tokenInput && meta.content && tokenInput.value !== meta.content) {
                tokenInput.value = meta.content;
            }
        }
    }, true);

    // Trigger 4: Periodic background refresh every 10 minutes to prevent idle expiration
    setInterval(refreshCsrfSession, 10 * 60 * 1000);
})();
</script>
