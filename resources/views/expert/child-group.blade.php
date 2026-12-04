@php
    $student = $group['student'];
@endphp
<x-ui.card data-recommendation-child="{{ $student->id }}">
    <header class="flex flex-wrap items-start gap-3">
        <x-ui.avatar :student="$student" alt="" />
        <div class="min-w-0 flex-1 space-y-1">
            <h2 class="text-lg font-bold">{{ $student->name }}</h2>
            <x-records.label :token="$student->section_token">{{ $student->section_display }}</x-records.label>
            <p class="flex flex-wrap gap-x-3 text-sm text-kl-ink-muted">
                <span>{{ trans_choice('expert.group_total', $group['total']) }}</span>
                @foreach(['severity' => $group['severities'], 'status' => $group['statuses']] as $type => $counts)
                    @php
                        $labels = collect($counts)->map(
                            // Formats each nonzero severity or status count.
                            fn (int $count, string $value) => __('expert.group_count', [
                                'count' => $count, 'label' => mb_strtolower(__('expert.'.$type.'.'.$value)),
                            ])
                        );
                    @endphp
                    <span>{{ $labels->implode(', ') }}</span>
                @endforeach
            </p>
        </div>
    </header>
    <div class="mt-3 divide-y divide-kl-border border-t border-kl-border">
        @foreach($group['items'] as $row)
            @include('expert.recommendation', ['row' => $row, 'reviewable' => $reviewable, 'grouped' => true])
        @endforeach
    </div>
    @if(!isset($filters['student']) && $group['total'] > $group['items']->count())
        <x-ui.button size="sm" variant="secondary" :href="route($target, ['student' => $student->id] + $filters)">
            {{ __('expert.view_child_all', ['count' => $group['total']]) }}
        </x-ui.button>
    @endif
</x-ui.card>
