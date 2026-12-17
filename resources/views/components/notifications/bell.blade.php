@props(['user', 'portal' => false])
@php($summary = app(\App\Modules\Notifications\Services\NotificationInbox::class)->summary($user))

<details class="shrink-0 sm:relative" data-notifications-bell
    x-data="{
        summary: @js($summary),
        timer: null,
        pending: false,
        label: @js(__('notifications.count', ['count' => '{count}'])),
        // Refreshes the owner's inbox while the tab is visible.
        async refresh() {
            if (document.hidden || this.pending) return;
            this.pending = true;
            try {
                const response = await fetch(@js(route('notifications.summary')), { headers: { Accept: 'application/json' } });
                if (response.ok) this.summary = await response.json();
            } catch {
                return;
            } finally {
                this.pending = false;
            }
        },
        // Starts one timer for this header.
        init() {
            this.timer = setInterval(() => this.refresh(), @js(1000 * config('kidlink.notifications.poll_seconds')));
        },
        // Releases the timer if the header is removed.
        destroy() {
            clearInterval(this.timer);
        }
    }"
    @focus.window="refresh()" @visibilitychange.document="refresh()"
    @click.outside="$el.open = false"
    @keydown.escape.stop="if ($el.open) { $el.open = false; $refs.trigger.focus(); }">
    <summary x-ref="trigger" class="kl-disclosure kl-touch kl-focus relative inline-flex cursor-pointer items-center justify-center rounded-full border border-kl-brand-blue/40 bg-kl-info-container hover:brightness-95"
        aria-label="{{ __('notifications.count', ['count' => $summary['unread']]) }}"
        :aria-label="label.replace('{count}', summary.unread)" :data-unread-count="summary.unread" data-unread-count="{{ $summary['unread'] }}">
        <x-notifications.bell-icon class="size-7 shrink-0" />
        <span aria-hidden="true" @if(!$summary['unread']) style="display:none" @endif
            x-show="summary.unread > 0" x-text="summary.unread > 99 ? '99+' : summary.unread"
            class="absolute -right-2.5 -top-2.5 rounded-full border-2 border-kl-surface bg-kl-primary px-1.5 py-0.5 font-mono text-xs font-bold text-kl-on-primary">{{ $summary['unread'] > 99 ? '99+' : $summary['unread'] }}</span>
    </summary>
    <div @class(['inset-x-3 z-30 mt-2 max-h-[65dvh] overflow-y-auto rounded-2xl border border-kl-border-soft bg-kl-surface p-3 shadow-lg sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:w-80',
        'absolute top-full' => $portal,
        'fixed top-20' => ! $portal])>
        <div class="mb-2 flex flex-wrap items-center justify-between gap-1">
            <h2 class="font-bold">{{ __('notifications.title') }}</h2>
            <form method="POST" action="{{ route('notifications.read-all') }}" x-show="summary.unread > 0">
                @csrf
                <x-ui.button size="sm" type="submit" variant="ghost">{{ __('notifications.mark_all') }}</x-ui.button>
            </form>
        </div>
        <p x-show="!summary.items.length" class="p-2 text-sm text-kl-ink-muted">{{ __('notifications.empty') }}</p>
        <ul class="divide-y divide-kl-border/40">
            <template x-for="item in summary.items" :key="item.id">
                <li>
                    <form method="POST" :action="@js(route('notifications.open', ['id' => 'NOTICE_ID'], false)).replace('NOTICE_ID', item.id)">
                        @csrf
                        <button type="submit" class="kl-touch kl-focus flex w-full items-center gap-2 rounded-lg p-2 text-left hover:bg-kl-surface-muted">
                            <i aria-hidden="true" :class="'ico ico-' + item.icon" class="shrink-0 text-xl text-kl-primary"></i>
                            <span class="min-w-0 flex-1 break-words">
                                <span class="block text-sm font-semibold" x-text="item.text"></span>
                                <span class="block text-xs text-kl-ink-muted" x-text="item.time"></span>
                            </span>
                            <span x-show="item.unread" class="size-2 shrink-0 rounded-full bg-kl-primary" :aria-label="@js(__('notifications.unread'))"></span>
                        </button>
                    </form>
                </li>
            </template>
        </ul>
        <x-ui.button :href="route('notifications.index')" size="sm" variant="secondary" class="mt-2 w-full">{{ __('notifications.view_all') }}</x-ui.button>
    </div>
</details>
