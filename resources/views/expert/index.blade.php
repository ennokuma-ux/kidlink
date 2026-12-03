@extends($admin ? 'layouts.admin' : 'layouts.teacher')

@section('title', __('expert.title'))
@section('page-title', __('expert.title'))

@section('content')
    @php
        $target = $admin ? 'admin.recommendations.index' : 'teacher.recommendations.index';
        $tabFilters = \Illuminate\Support\Arr::except($filters, ['tab', 'status', 'evaluation']);
    @endphp
    <div class="space-y-5">
        <x-ui.page-header :title="__('expert.title')">
            <x-slot:actions>
                @if($admin)
                    <x-ui.button :href="route('admin.expert.rules')" variant="secondary">{{ __('expert.rule_base') }}</x-ui.button>
                    <form method="POST" action="{{ route('admin.expert.run') }}">
                        @csrf
                        @unless($admin)
                    <x-records.filters :section-field="false" />
                @endunless
                <x-ui.button type="submit">{{ __('expert.run_now') }}</x-ui.button>
                    </form>
                @endif
            </x-slot:actions>
        </x-ui.page-header>
        @include('expert.feedback')
        <nav class="flex gap-2" aria-label="{{ __('expert.status_label') }}">
            <x-ui.button :href="route($target, ['tab' => 'pending'] + $tabFilters)" variant="secondary">{{ __('expert.pending') }}</x-ui.button>
            <x-ui.button :href="route($target, ['tab' => 'history'] + $tabFilters)" variant="secondary">{{ __('expert.history') }}</x-ui.button>
        </nav>
        <x-ui.card>
            <form method="GET" action="{{ route($target) }}" class="flex flex-wrap items-end gap-3">
                @foreach(['tab', 'student', 'evaluation', 'section', 'school_year'] as $hidden)
                    @isset($filters[$hidden])
                        <input type="hidden" name="{{ $hidden }}" value="{{ $filters[$hidden] }}">
                    @endisset
                @endforeach
                @foreach([
                    'status' => [__('expert.status_label'), \App\Modules\Expert\Enums\RecommendationStatus::cases()],
                    'severity' => [__('expert.severity_label'), \App\Modules\Expert\Enums\Severity::cases()],
                    'category' => [__('expert.category_label'), \App\Modules\Expert\Enums\Category::cases()],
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
        @forelse($recommendations as $row)
            @include('expert.recommendation', ['row' => $row, 'reviewable' => !$admin])
        @empty
            <x-ui.empty-state :message="__('expert.empty')" />
        @endforelse
        <x-school-year.pagination :paginator="$recommendations" />
    </div>
@endsection
