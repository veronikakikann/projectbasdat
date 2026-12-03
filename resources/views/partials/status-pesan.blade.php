<script>
    (() => {
        const url = @json(route('lamaran.chat.ringkasan'));
        const navChat = document.querySelector('[data-inbox-chat]');
        const navNotif = document.querySelector('[data-inbox-notification]');
        let inProgress = false;

        function showCount(element, count, description) {
            if (!element) return;
            element.textContent = count > 99 ? '99+' : String(count);
            element.setAttribute('aria-label', count + ' ' + description);
            element.hidden = count === 0;
        }

        async function refresh() {
            if (document.hidden || inProgress) return;
            inProgress = true;
            try {
                const response = await fetch(url, { cache: 'no-store', headers: { Accept: 'application/json' } });
                if (!response.ok || response.redirected) return;
                const counts = await response.json();
                showCount(navChat, counts.chat, 'pesan belum terbaca');
                showCount(navNotif, counts.notifikasi, 'notifikasi belum terbaca');
                document.querySelectorAll('[data-chat-count]').forEach(badge => {
                    showCount(badge, counts.per_chat[badge.dataset.chatCount] || 0, 'pesan belum terbaca');
                });
            } catch {
                // Keep the last known counts during a connection error.
            } finally {
                inProgress = false;
            }
        }

        document.addEventListener('visibilitychange', refresh);
        document.addEventListener('bursa-inbox-update', refresh);
        window.setInterval(refresh, 10000);
        refresh();
    })();
</script>
