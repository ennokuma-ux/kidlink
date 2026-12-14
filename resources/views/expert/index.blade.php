@extends($admin ? 'layouts.admin' : 'layouts.teacher')

@section('title', __('expert.title'))
@section('page-title', __('expert.title'))
@section('page-subtitle', __($admin ? 'admin_revision.recommendation_sub' : 'cdw.recommendations_subtitle'))

@section('content')
    @php
        $target = $admin ? 'admin.recommendations.index' : 'teacher.recommendations.index';
        $tabFilters = \Illuminate\Support\Arr::except($filters, ['tab', 'status', 'evaluation']);
    @endphp
    <div class="space-y-5">
        @if($admin)
            <x-ui.page-header :title="__('expert.title')">
                <x-slot:actions>
                    <x-ui.button :href="route('admin.expert.rules')" variant="secondary">{{ __('expert.rule_base') }}</x-ui.button>
                    <form method="POST" action="{{ route('admin.expert.run') }}">
                        @csrf
                        <x-ui.button type="submit">{{ __('expert.run_now') }}</x-ui.button>
                    </form>
                </x-slot:actions>
            </x-ui.page-header>
        @endif
        @include('expert.feedback')
        <details id="recommendation-guide" class="rounded-xl border border-kl-border bg-kl-surface p-4" @if($guideOpen) open @endif
            data-guide-url="{{ route('recommendations.guide') }}">
            <summary class="kl-touch kl-focus cursor-pointer text-lg font-bold">{{ __('expert.guide_title') }}</summary>
            <div class="mt-3 space-y-3">
                @foreach(__('expert.guide_intro') as $sentence)
                    <p>{{ $sentence }}</p>
                @endforeach
                <ol class="flex flex-wrap items-center gap-2 text-sm" aria-label="{{ __('expert.guide_title') }}">
                    @foreach(__('expert.steps') as $step => $label)
                        <li class="flex items-center gap-2">
                            <span class="flex size-7 items-center justify-center rounded-full bg-kl-surface-muted font-bold text-kl-primary">{{ $loop->iteration }}</span>
                            <span class="font-semibold">{{ $label }}</span>
                            @unless($loop->last)
                                <svg class="size-4 text-kl-ink-muted" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                            @endunless
                        </li>
                    @endforeach
                </ol>
            </div>
        </details>
        <details class="rounded-xl border border-kl-border bg-kl-surface p-4">
            <summary class="kl-touch kl-focus cursor-pointer text-lg font-bold">{{ __('expert.codes_title') }}</summary>
            <dl class="mt-3 divide-y divide-kl-border">
                @foreach($guide as $rule)
                    <div class="space-y-1 py-3" data-rule-code="{{ $rule['code'] }}">
                        <dt class="font-semibold"><span class="rounded border border-kl-border px-2 py-0.5 text-xs">{{ $rule['code'] }}</span> {{ $rule['name'] }}</dt>
                        <dd>{{ $rule['meaning'] }}</dd>
                        <dd class="text-sm"><span class="font-semibold">{{ __('expert.codes_trigger') }}:</span> {{ implode('; ', $rule['triggers']) }}</dd>
                        <dd class="text-sm"><span class="font-semibold">{{ __('expert.codes_action') }}:</span> {{ $rule['action'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </details>
        <nav class="flex gap-2" aria-label="{{ __('expert.status_label') }}">
            <x-ui.button :href="route($target, ['tab' => 'pending'] + $tabFilters)" variant="secondary">{{ __('expert.pending') }}</x-ui.button>
            <x-ui.button :href="route($target, ['tab' => 'history'] + $tabFilters)" variant="secondary">{{ __('expert.history') }}</x-ui.button>
        </nav>
        @php($chipFilters = \Illuminate\Support\Arr::except($filters, ['category', 'page']))
        <nav class="flex flex-wrap items-center gap-2" aria-label="{{ __('expert.chips_label') }}">
            <span class="text-sm font-semibold">{{ __('expert.chips_label') }}</span>
            <x-ui.button size="sm" :variant="isset($filters['category']) ? 'secondary' : 'primary'" :href="route($target, $chipFilters)">{{ __('expert.all') }}</x-ui.button>
            @foreach($chips as $category => $prefix)
                <x-ui.button size="sm" :variant="($filters['category'] ?? null) === $category ? 'primary' : 'secondary'"
                    :href="route($target, ['category' => $category] + $chipFilters)" title="{{ __('expert.category.'.$category) }}"
                    data-category-chip="{{ $category }}">{{ $prefix }}</x-ui.button>
            @endforeach
        </nav>
        <x-ui.card data-ajax-filter-scope>
            <form method="GET" action="{{ route($target) }}" class="flex flex-wrap items-end gap-3">
                @foreach(['tab', 'student', 'evaluation', 'section', 'school_year', 'category'] as $hidden)
                    @isset($filters[$hidden])
                        <input type="hidden" name="{{ $hidden }}" value="{{ $filters[$hidden] }}">
                    @endisset
                @endforeach
                @foreach([
                    'status' => [__('expert.status_label'), \App\Modules\Expert\Enums\RecommendationStatus::cases()],
                    'severity' => [__('expert.severity_label'), \App\Modules\Expert\Enums\Severity::cases()],
                ] as $key => [$label, $options])
                    <x-ui.field :name="$key" :label="$label" as="select">
                            <option value="">{{ __('expert.all') }}</option>
                            @foreach($options as $option)
                                <option value="{{ $option->value }}" @selected(($filters[$key] ?? null) === $option->value)>{{ __('expert.'.$key.'.'.$option->value) }}</option>
                            @endforeach
                    </x-ui.field>
                @endforeach
                @if($admin)
                    <x-ui.field name="rule" :label="__('expert.rule')" as="select">
                            <option value="">{{ __('expert.all') }}</option>
                            @foreach($rules as $rule)
                                <option value="{{ $rule->code }}" @selected(($filters['rule'] ?? null) === $rule->code)>{{ $rule->code }} {{ __('expert.rule_status.'.$rule->status->value) }}</option>
                            @endforeach
                    </x-ui.field>
                @endif
                @unless($admin)
                    <x-records.filters :section-field="false" />
                @endunless
                <x-ui.button type="submit">{{ __('expert.apply') }}</x-ui.button>
            </form>
            @if($admin)
                @php($yearFilters = \Illuminate\Support\Arr::except($filters, ['school_year', 'section']))
                <details class="mt-4" @if($years->currentPage() > 1 || isset($filters['school_year'])) open @endif>
                    <summary class="kl-touch kl-focus cursor-pointer font-semibold">{{ __('expert.year') }}</summary>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button size="sm" variant="secondary" :href="route($target, $yearFilters)">{{ __('expert.all') }}</x-ui.button>
                        @foreach($years as $year)
                            <x-ui.button size="sm" :variant="(int) ($filters['school_year'] ?? 0) === $year->id ? 'primary' : 'secondary'"
                                :href="route($target, ['school_year' => $year->id] + $yearFilters)">{{ $year->label }}</x-ui.button>
                        @endforeach
                    </div>
                    <x-school-year.pagination :paginator="$years" />
                </details>
            @endif
            @php($sectionFilters = \Illuminate\Support\Arr::except($filters, ['section']))
            <details class="mt-4" @if($sections->currentPage() > 1 || isset($filters['section'])) open @endif>
                <summary class="kl-touch kl-focus cursor-pointer font-semibold">{{ __('expert.section') }}</summary>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button size="sm" variant="secondary" :href="route($target, $sectionFilters)">{{ __('expert.all') }}</x-ui.button>
                    @foreach($sections as $section)
                        <x-ui.button size="sm" :variant="(int) ($filters['section'] ?? 0) === $section->id ? 'primary' : 'secondary'"
                            :href="route($target, ['section' => $section->id] + $sectionFilters)">{{ $section->display_name }} ({{ $section->schoolYear->label }})</x-ui.button>
                    @endforeach
                </div>
                <x-school-year.pagination :paginator="$sections" />
            </details>
        </x-ui.card>
        <div class="space-y-5" data-ajax-filter-scope>
            <div class="grid items-start gap-5 lg:grid-cols-2">
            @forelse($groups as $group)
                @include('expert.child-group', ['group' => $group, 'reviewable' => !$admin])
            @empty
                <x-ui.empty-state :message="__('expert.empty')" />
            @endforelse
            </div>
            <x-school-year.pagination :paginator="$recommendations" />
        </div>
    </div>
@endsection

@push('scripts')
<script data-page-script>
    // Saves the explainer's open or closed state so it stays that way on the next visit.
    document.getElementById('recommendation-guide')?.addEventListener('toggle', function () {
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        fetch(this.dataset.guideUrl, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token},
            body: JSON.stringify({open: this.open}),
        });
    });
</script>
@endpush
