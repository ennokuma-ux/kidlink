@props(['recommendations', 'missingRecords', 'target'])

<div class="mb-8 space-y-4">
    <x-ui.card>
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-semibold">{{ __('expert.title') }}</h2>
            <x-ui.button :href="$target" variant="secondary" size="sm">{{ __('expert.full_list') }}</x-ui.button>
        </div>
        @forelse($recommendations as $row)
            <div class="flex flex-wrap items-center gap-2 border-t border-kl-border py-3">
                <x-ui.avatar :student="$row->student" />
                <div class="min-w-0 flex-1">
                    <p class="font-semibold">{{ $row->student->name }} · {{ \App\Modules\Expert\Services\RuleText::localized($row->rule_snapshot['name']) }}</p>
                    <p class="text-sm">{{ \App\Modules\Expert\Services\RuleText::recommendation($row) }}</p>
                    <p class="text-xs text-kl-ink-muted">{{ $row->rule_snapshot['source']['citation'] }}</p>
                </div>
                <x-ui.badge :variant="$row->rule_snapshot['status'] === 'draft' ? 'warning' : 'info'">{{ __('expert.rule_status.'.$row->rule_snapshot['status']) }}</x-ui.badge>
                <x-ui.badge>{{ __('expert.severity.'.$row->severity->value) }}</x-ui.badge>
            </div>
        @empty
            <p class="text-sm text-kl-ink-muted">{{ __('expert.empty') }}</p>
        @endforelse
    </x-ui.card>

    @if($missingRecords->total() > 0)
        <x-ui.card>
            <h2 class="mb-3 text-lg font-semibold">{{ __('expert.missing') }}</h2>
            <ul class="divide-y divide-kl-border">
                @foreach($missingRecords as $child)
                    <li class="py-2">
                        <p class="font-medium">{{ $child->full_name ?: $child->first_name.' '.$child->last_name }}</p>
                        <ul class="list-disc pl-5 text-sm text-kl-ink-muted">
                            @unless($child->has_attendance)<li>{{ __('expert.missing_attendance') }}</li>@endunless
                            @unless($child->has_games)<li>{{ __('expert.missing_games') }}</li>@endunless
                            @unless($child->has_eccd)<li>{{ __('expert.missing_eccd') }}</li>@endunless
                        </ul>
                    </li>
                @endforeach
            </ul>
            <x-school-year.pagination :paginator="$missingRecords" />
        </x-ui.card>
    @endif
</div>
