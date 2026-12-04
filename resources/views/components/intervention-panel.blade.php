@props(['recommendations', 'missingRecords', 'route', 'student' => null])

<div class="mb-8 space-y-4">
    <x-ui.card data-ajax-filter-scope>
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-semibold">{{ __('expert.title') }}</h2>
            <x-ui.button :href="route($route, $student ? ['student' => $student->id] : [])" variant="secondary" size="sm">{{ __('expert.full_list') }}</x-ui.button>
        </div>
        @forelse($recommendations as $group)
            <div class="flex items-start gap-3 border-t border-kl-border py-3" data-intervention-child="{{ $group['student']->id }}">
                <x-ui.avatar :student="$group['student']" alt="" />
                <div class="min-w-0 flex-1">
                    <p class="font-semibold">{{ $group['student']->name }}</p>
                    <ul class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                        @foreach($group['items'] as $row)
                            <li class="inline-flex flex-wrap items-center gap-1">
                                {{ \App\Modules\Expert\Services\RuleText::localized($row->rule_snapshot['name']) }}
                                <x-records.label :token="\App\Support\RecordColors::token('severity', $row->severity->value)">{{ __('expert.severity.'.$row->severity->value) }}</x-records.label>
                            </li>
                        @endforeach
                    </ul>
                    @if($group['total'] > $group['items']->count())
                        <x-ui.button size="sm" variant="secondary" :href="route($route, ['student' => $group['student']->id])">
                            {{ __('expert.view_child_all', ['count' => $group['total']]) }}
                        </x-ui.button>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-sm text-kl-ink-muted">{{ __('expert.empty') }}</p>
        @endforelse
        <x-school-year.pagination :paginator="$recommendations" />
    </x-ui.card>

    @if($missingRecords->total() > 0)
        <x-ui.card data-ajax-filter-scope>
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
