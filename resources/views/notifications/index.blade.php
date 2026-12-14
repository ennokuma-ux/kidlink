@extends(match(auth()->user()->role) {
    'super_admin' => 'layouts.admin',
    'teacher' => 'layouts.teacher',
    'parent' => 'layouts.parent',
    default => 'layouts.announcements',
})

@section('title', __('notifications.title'))
@section('page-title', __('notifications.title'))

@section('content')
<div class="space-y-6">
    @if(session('status'))
        <x-ui.alert>{{ session('status') }}</x-ui.alert>
    @endif
    <div class="flex flex-wrap gap-2">
        <x-ui.button :href="route('notifications.index')" :variant="$unread ? 'secondary' : 'info'" :aria-current="$unread ? null : 'page'">{{ __('notifications.all') }}</x-ui.button>
        <x-ui.button :href="route('notifications.index', ['unread' => 1])" :variant="$unread ? 'info' : 'secondary'" :aria-current="$unread ? 'page' : null">{{ __('notifications.unread') }}</x-ui.button>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <x-ui.button type="submit" variant="ghost">{{ __('notifications.mark_all') }}</x-ui.button>
        </form>
    </div>
    <x-ui.card>
        <ul class="divide-y divide-kl-border/40">
            @forelse($items as $item)
                <li>
                    <form method="POST" action="{{ route('notifications.open', $item['id']) }}">
                        @csrf
                        <button class="kl-touch kl-focus flex w-full items-center gap-3 rounded-2xl p-3 text-left hover:bg-kl-surface-muted" type="submit">
                            <x-icon :name="$item['icon']" class="grid size-12 shrink-0 place-items-center rounded-full bg-kl-info-container text-xl text-kl-on-info-container" />
                            <span class="min-w-0 flex-1 break-words">
                                <span class="block font-semibold">{{ $item['text'] }}</span>
                                <span class="font-mono text-sm text-kl-ink-muted">{{ $item['time'] }}</span>
                            </span>
                            @if($item['unread'])
                                <x-ui.badge :variant="auth()->user()->role === 'parent' ? 'danger' : 'info'">{{ __('notifications.unread') }}</x-ui.badge>
                            @endif
                        </button>
                    </form>
                </li>
            @empty
                <li><x-ui.empty-state :message="__('notifications.empty')" /></li>
            @endforelse
        </ul>
    </x-ui.card>
    <x-school-year.pagination :paginator="$items" />
</div>
@endsection
