{{--
    Notification bell with unread badge. Usage: @include('partials.notif-bell')
    Optional: ['variant' => 'dark'] on light backgrounds (default is for the
    green sidebar / nav). Class-based (not id) so a page can show it twice
    (admin/PIC sidebar + mobile header); the polling script is emitted once.
--}}
@auth
    @php
        $unreadCount = \App\Services\NotificationService::unreadCount(auth()->id());
    @endphp
    <div class="notif-bell {{ ($variant ?? '') === 'dark' ? 'notif-bell-dark' : '' }}">
        <a href="{{ route('notifications.index') }}"
           class="bell-btn js-notif-bell"
           aria-label="Notifications{{ $unreadCount ? " ($unreadCount unread)" : '' }}">
            <svg class="bell-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
            <span class="bell-badge js-notif-badge" @if(!$unreadCount) hidden @endif>
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        </a>
    </div>

    @once
    <script>
    (function () {
        function refreshNotifCount() {
            if (document.hidden) return; // don't poll background tabs
            fetch(@json(route('notifications.count')), {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (data) {
                    if (!data) return;
                    var count = data.count;
                    var text = count > 99 ? '99+' : String(count);
                    document.querySelectorAll('.js-notif-badge').forEach(function (badge) {
                        badge.textContent = text;
                        badge.hidden = count <= 0;
                    });
                    document.querySelectorAll('.js-notif-bell').forEach(function (btn) {
                        btn.setAttribute('aria-label', count > 0 ? 'Notifications (' + count + ' unread)' : 'Notifications');
                    });
                })
                .catch(function () {});
        }

        // Poll every 60 seconds
        setInterval(refreshNotifCount, 60000);
        document.addEventListener('visibilitychange', refreshNotifCount);
    })();
    </script>
    @endonce
@endauth
