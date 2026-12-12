<details class="notice-menu" data-notice-menu
    data-inbox-url="{{ route('notifications.index', absolute: false) }}"
    data-read-all-url="{{ route('notifications.read-all', absolute: false) }}"
    data-channel="private-notifications.{{ auth()->id() }}"
    data-auth-url="{{ url('/broadcasting/auth') }}"
    @if (config('broadcasting.default') === 'reverb')
        data-ws-key="{{ config('broadcasting.connections.reverb.key') }}"
        data-ws-host="{{ config('broadcasting.connections.reverb.options.host') }}"
        data-ws-port="{{ config('broadcasting.connections.reverb.options.port') }}"
        data-ws-scheme="{{ config('broadcasting.connections.reverb.options.scheme') }}"
    @endif>
    <summary class="notice-bell" aria-label="Thông báo" title="Thông báo">
        <i class="bi bi-bell" aria-hidden="true"></i>
        <span class="notice-badge" data-notice-count aria-hidden="true" hidden></span>
    </summary>
    <div class="notice-panel">
        <div class="notice-panel-header">
            <strong>Thông báo</strong>
            <button class="btn btn-sm btn-outline-shop" type="button" data-notice-read-all hidden>Đọc tất cả</button>
        </div>
        <div class="notice-menu-list" data-notice-items aria-live="polite"></div>
        <a class="notice-all" href="{{ route('notifications.index') }}">Xem tất cả thông báo</a>
    </div>
</details>
