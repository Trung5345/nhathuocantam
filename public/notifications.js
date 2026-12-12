const noticeMenu = document.querySelector('[data-notice-menu]');
if (noticeMenu) {
    const bell = noticeMenu.querySelector('summary');
    const badge = noticeMenu.querySelector('[data-notice-count]');
    const items = noticeMenu.querySelector('[data-notice-items]');
    const readAllButton = noticeMenu.querySelector('[data-notice-read-all]');
    const toastStack = document.querySelector('[data-notice-toasts]');
    const announcement = document.querySelector('[data-notice-announcement]');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': csrf };
    let activeRequest;
    let refreshTimer;
    let connected = false;
    const pendingKeys = new Set();
    const displayedNotices = new Set();

    const showToast = (notice) => {
        if (displayedNotices.has(notice.id)) return;
        displayedNotices.add(notice.id);
        if (displayedNotices.size > 64) displayedNotices.delete(displayedNotices.values().next().value);

        const toast = document.createElement('div');
        toast.className = 'notice-toast';
        const icon = document.createElement('i');
        icon.className = 'bi bi-bell';
        icon.setAttribute('aria-hidden', 'true');
        const link = document.createElement('a');
        link.className = 'notice-toast-content';
        link.href = notice.url;
        link.dataset.readUrl = notice.read_url;
        const title = document.createElement('strong');
        title.textContent = notice.title;
        const body = document.createElement('span');
        body.textContent = notice.body;
        link.append(title, body);
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'notice-toast-close';
        close.setAttribute('aria-label', 'Đóng thông báo');
        close.textContent = '×';
        toast.append(icon, link, close);

        let dismissTimer;
        const dismiss = () => {
            clearTimeout(dismissTimer);
            const hadFocus = toast.contains(document.activeElement);
            toast.remove();
            if (hadFocus) bell.focus({ preventScroll: true });
        };
        const scheduleDismiss = () => {
            clearTimeout(dismissTimer);
            if (!toast.matches(':hover') && !toast.contains(document.activeElement)) {
                dismissTimer = setTimeout(dismiss, 8000);
            }
        };
        close.addEventListener('click', dismiss);
        toast.addEventListener('pointerenter', () => clearTimeout(dismissTimer));
        toast.addEventListener('pointerleave', scheduleDismiss);
        toast.addEventListener('focusin', () => clearTimeout(dismissTimer));
        toast.addEventListener('focusout', () => queueMicrotask(scheduleDismiss));

        if (toastStack.childElementCount >= 3) {
            [...toastStack.children].reverse().find((item) => !item.contains(document.activeElement))?.remove();
        }
        toastStack.prepend(toast);
        announcement.textContent = `${notice.title}. ${notice.body}`;
        scheduleDismiss();
    };

    const render = ({ items: notices, unread }) => {
        badge.hidden = unread === 0;
        badge.textContent = unread > 99 ? '99+' : unread;
        bell.setAttribute('aria-label', unread ? `Thông báo, ${unread} chưa đọc` : 'Thông báo');
        readAllButton.hidden = unread === 0;

        if (!notices.length) {
            const empty = document.createElement('p');
            empty.className = 'notice-empty';
            empty.textContent = 'Bạn chưa có thông báo.';
            items.replaceChildren(empty);
            return;
        }

        const rows = notices.map((notice) => {
            const link = document.createElement('a');
            link.className = notice.unread ? 'notice-row notice-unread' : 'notice-row';
            link.href = notice.url;
            link.dataset.readUrl = notice.read_url;
            const title = document.createElement('strong');
            title.textContent = notice.title;
            const body = document.createElement('span');
            body.textContent = notice.body;
            const time = document.createElement('small');
            time.textContent = notice.time;
            link.append(title, body, time);
            return link;
        });
        const focusedReadUrl = items.contains(document.activeElement) ? document.activeElement.dataset.readUrl : null;
        items.replaceChildren(...rows);
        if (focusedReadUrl) {
            rows.find((row) => row.dataset.readUrl === focusedReadUrl)?.focus({ preventScroll: true });
        }
    };

    const refresh = async () => {
        activeRequest?.abort();
        activeRequest = new AbortController();
        const { signal } = activeRequest;
        const keys = document.hidden ? [] : [...pendingKeys].slice(0, 16);
        const url = new URL(noticeMenu.dataset.inboxUrl, location.href);
        keys.forEach((key) => url.searchParams.append('events[]', key));
        try {
            const response = await fetch(url, { headers, signal, cache: 'no-store' });
            if (!response.ok) return;

            const payload = await response.json();
            if (signal.aborted) return;
            render(payload);
            if (keys.length && !document.hidden) {
                keys.forEach((key) => pendingKeys.delete(key));
                payload.live.slice(0, 3).reverse().forEach(showToast);
                if (pendingKeys.size) scheduleRefresh();
            }
        } catch {
            // Leave the last successful result available and retry on the next refresh.
        }
    };

    const scheduleRefresh = (event) => {
        if (/^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/i.test(event?.notice_key ?? '')) {
            pendingKeys.add(event.notice_key);
        }
        if (document.hidden) return;
        clearTimeout(refreshTimer);
        refreshTimer = setTimeout(refresh, 120);
    };

    noticeMenu.addEventListener('toggle', () => {
        if (noticeMenu.open) refresh();
    });
    document.addEventListener('pointerdown', (event) => {
        if (noticeMenu.open && !noticeMenu.contains(event.target)) noticeMenu.open = false;
    });
    noticeMenu.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && noticeMenu.open) {
            noticeMenu.open = false;
            bell.focus();
        }
    });
    const openNotice = async (event) => {
        const link = event.target.closest('a[data-read-url]');
        if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        await fetch(link.dataset.readUrl, { method: 'PATCH', headers, signal: AbortSignal.timeout?.(2000) }).catch(() => {});
        location.assign(link.href);
    };
    items.addEventListener('click', openNotice);
    toastStack.addEventListener('click', openNotice);
    readAllButton.addEventListener('click', async () => {
        readAllButton.disabled = true;
        try {
            await fetch(noticeMenu.dataset.readAllUrl, { method: 'PATCH', headers });
            await refresh();
        } catch {
            // Keep the button available if the request failed.
        } finally {
            readAllButton.disabled = false;
        }
    });

    if (window.Pusher && noticeMenu.dataset.wsKey) {
        const port = Number(noticeMenu.dataset.wsPort);
        const client = new window.Pusher(noticeMenu.dataset.wsKey, {
            cluster: 'mt1',
            wsHost: noticeMenu.dataset.wsHost,
            wsPort: port,
            wssPort: port,
            forceTLS: noticeMenu.dataset.wsScheme === 'https',
            enabledTransports: ['ws', 'wss'],
            disableStats: true,
            channelAuthorization: { endpoint: noticeMenu.dataset.authUrl, headers: { 'X-CSRF-TOKEN': csrf } },
        });
        const channel = client.subscribe(noticeMenu.dataset.channel);
        channel.bind('pusher:subscription_succeeded', () => {
            connected = true;
            refresh();
        });
        channel.bind('notifications.updated', scheduleRefresh);
        client.connection.bind('state_change', ({ current }) => {
            if (current !== 'connected') connected = false;
        });
    }

    setInterval(() => {
        if (!connected && !document.hidden) refresh();
    }, 25000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refresh();
    });
    refresh();
}
