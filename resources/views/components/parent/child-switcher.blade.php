@props(['children', 'child', 'search' => null])

@if($child && ($children->total() > 1 || filled($search)))
    <x-ui.card>
        <details @if($children->currentPage() > 1 || filled($search)) open @endif>
            <summary class="kl-focus cursor-pointer rounded-lg font-semibold">
                {{ __('eccd_checklist.child_choices') }} <span class="font-normal text-kl-ink-muted">· {{ $child->name }}</span>
            </summary>
            @if($search !== null)
                <form method="GET" action="{{ route(request()->route()->getName()) }}" class="mt-3 flex flex-wrap items-end gap-2">
                    <input type="hidden" name="child_id" value="{{ $child->id }}">
                    @foreach(request()->only('month', 'game') as $filter => $value)
                        @if(is_string($value))
                            <input type="hidden" name="{{ $filter }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <x-ui.field name="child_search" :label="__('child.search_children_placeholder')" type="search" :value="$search" />
                    <x-ui.filter-actions size="sm" icon="search" :apply="__('notifications.search')" :reset="route(request()->route()->getName())" />
                </form>
            @endif
            <div class="mt-3 flex flex-wrap gap-2">
                @forelse($children as $choice)
                    <x-ui.button size="sm" :variant="$choice->is($child) ? 'info' : 'secondary'"
                        :aria-current="$choice->is($child) ? 'true' : null"
                        :href="route(request()->route()->getName(), ['child_id' => $choice->id] + request()->only('month'))">{{ $choice->name }}</x-ui.button>
                @empty
                    <p class="text-sm text-kl-ink-muted">{{ __('child.no_matching_children') }}</p>
                @endforelse
            </div>
            <x-school-year.pagination :paginator="$children" />
        </details>
    </x-ui.card>
@endif
