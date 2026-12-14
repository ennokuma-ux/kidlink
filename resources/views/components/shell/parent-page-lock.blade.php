<script>
    {
        const pageKey = @json(request()->route()->getName());
        const heartbeatUrl = @json(route('parent.page-lock.heartbeat'));
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

        // Renews the parent's current device lease and reloads if it expires.
        const heartbeat = async () => {
            try {
                const body = new URLSearchParams({ page_key: pageKey });
                const response = await fetch(heartbeatUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
                    },
                    body
                });
                if (response.status === 409) {
                    window.location.reload();
                }
            } catch {
                return;
            }
        };

        const timer = window.setInterval(heartbeat, 30000);

        // Stops the heartbeat when the parent leaves this page.
        const stopHeartbeat = () => window.clearInterval(timer);
        window.addEventListener('pagehide', stopHeartbeat);
    }
</script>
