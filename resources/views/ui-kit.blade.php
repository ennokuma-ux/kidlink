@extends('layouts.app')

@section('title', __('design.kit.title'))
@section('body-class', 'text-kl-ink')

@section('content')
<x-ui.app-header :user="auth()->user()">{{ __('design.kit.title') }}</x-ui.app-header>
<main class="mx-auto max-w-6xl space-y-5 px-4 py-6 sm:px-6">
    <x-ui.card :title="__('design.kit.controls')" :subtitle="__('design.kit.controls_subtitle')" class="space-y-5">
        <x-slot:actions>
            <x-ui.button href="#kit-child" variant="ghost" size="sm">{{ __('design.kit.child_theme') }}</x-ui.button>
        </x-slot:actions>
        <x-ui.rainbow class="max-w-xs" />

        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button size="sm">{{ __('design.kit.primary') }}</x-ui.button>
            <x-ui.button variant="secondary">{{ __('design.kit.secondary') }}</x-ui.button>
            <x-ui.button variant="danger" size="lg">{{ __('design.kit.danger') }}</x-ui.button>
            <x-ui.button variant="success">{{ __('design.kit.success_button') }}</x-ui.button>
            <x-ui.button variant="warning">{{ __('design.kit.warning_button') }}</x-ui.button>
            <x-ui.button variant="neutral">{{ __('design.kit.neutral_button') }}</x-ui.button>
            <x-ui.button variant="ghost" href="#kit-records">{{ __('design.kit.ghost') }}</x-ui.button>
            <x-ui.button loading>{{ __('design.kit.primary') }}</x-ui.button>
            <x-ui.button disabled>{{ __('design.kit.disabled') }}</x-ui.button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.field name="demo_contact" type="tel" :label="__('design.kit.contact')" required
                :help="__('design.kit.contact_help')" :tooltip="__('design.kit.contact_tip')" />
            <x-ui.field as="select" name="demo_language" :label="__('design.kit.language')">
                @foreach(config('app.supported_locales') as $locale => $label)
                    <option value="{{ $locale }}" @selected(app()->getLocale() === $locale)>{{ $label }}</option>
                @endforeach
            </x-ui.field>
            <x-ui.field as="textarea" name="demo_notes" :label="__('design.kit.notes')" rows="3" class="min-h-24" />
            <x-ui.field name="demo_password" :label="__('design.kit.password')" password-toggle autocomplete="new-password" />
            <label class="kl-touch flex cursor-pointer items-center justify-between gap-2 rounded-xl bg-kl-surface-muted px-3 py-2 font-semibold text-kl-ink">
                {{ __('design.kit.email_alerts') }}
                <input type="checkbox" name="demo_alerts" checked class="size-6 accent-kl-primary">
            </label>
        </div>
    </x-ui.card>

    <div id="kit-records" class="grid gap-4 lg:grid-cols-2">
        <x-ui.card class="space-y-4">
            <x-ui.page-header :title="__('design.kit.records')" />
            @php
                $kitColumns = [__('design.kit.account'), __('design.kit.status')];
                $kitFilter = request()->query('kit-status') === 'approved' ? 'approved' : 'pending';
                $kitChips = [
                    ['label' => __('design.kit.pending'), 'href' => '?kit-status=pending#kit-records', 'active' => $kitFilter === 'pending', 'count' => 3],
                    ['label' => __('design.kit.approved'), 'href' => '?kit-status=approved#kit-records', 'active' => $kitFilter === 'approved', 'count' => 1],
                ];
                $kitPage = request()->query('page') === '2' ? 2 : 1;
                $kitPaginator = new \Illuminate\Pagination\LengthAwarePaginator([], 4, 2, $kitPage, [
                    'path' => route('ui-kit'), 'query' => ['kit-status' => $kitFilter], 'fragment' => 'kit-records',
                ]);
            @endphp
            <x-ui.chips :label="__('design.kit.status')" :items="$kitChips" />
            <x-ui.table :columns="$kitColumns" :mono-columns="[$kitColumns[0]]" :caption="__('design.kit.records')">
                <tr role="row">
                    <x-ui.table-cell :label="$kitColumns[0]">{{ __('design.kit.example') }}</x-ui.table-cell>
                    <x-ui.table-cell :label="$kitColumns[1]">
                        <x-ui.badge :variant="$kitFilter === 'pending' ? 'warning' : 'success'">{{ __('design.kit.'.$kitFilter) }}</x-ui.badge>
                    </x-ui.table-cell>
                </tr>
            </x-ui.table>
            <x-school-year.pagination :paginator="$kitPaginator" />
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge>{{ __('design.kit.archived') }}</x-ui.badge>
                <x-ui.badge variant="success">{{ __('design.kit.approved') }}</x-ui.badge>
                <x-ui.badge variant="info">{{ __('design.kit.active') }}</x-ui.badge>
                <x-ui.badge variant="warning">{{ __('design.kit.pending') }}</x-ui.badge>
                <x-ui.badge variant="danger">{{ __('design.kit.rejected') }}</x-ui.badge>
                <x-ui.badge variant="violet">{{ __('design.kit.violet_badge') }}</x-ui.badge>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.confirm :title="__('design.kit.archive_title')" :consequence="__('design.kit.archive_consequence')"
                    :verb="__('design.kit.archive')" />
                <x-ui.confirm variant="secondary" :title="__('design.kit.archive_title')" :consequence="__('design.kit.archive_consequence')"
                    :trigger="__('design.kit.archive_verb')" :verb="__('design.kit.archive')" :typed-verb="__('design.kit.archive_verb')" />
            </div>
        </x-ui.card>

        <x-ui.card class="space-y-3">
            <x-ui.alert variant="success" dismissible>{{ __('design.kit.success') }}</x-ui.alert>
            <x-ui.alert variant="info">{{ __('design.kit.info') }}</x-ui.alert>
            <x-ui.alert variant="warning">{{ __('design.kit.warning') }}</x-ui.alert>
            <x-ui.alert variant="danger">{{ __('design.kit.error') }}</x-ui.alert>
        </x-ui.card>
    </div>

    <div id="kit-announcements" class="grid gap-4 sm:grid-cols-2">
        <x-ui.stat :title="__('design.kit.pending_count')" :value="3" suffix="/ 4" :subtitle="__('design.kit.count_detail')"
            icon="flag" variant="warning">
            <x-slot:badge>{{ __('design.kit.pending') }}</x-slot:badge>
        </x-ui.stat>
        <x-ui.card class="flex flex-wrap items-center gap-2">
            <x-ui.page-header :title="__('design.kit.announcements')" class="mr-auto" />
            <span class="kl-touch relative inline-flex items-center justify-center rounded-full border border-kl-border bg-kl-surface px-2 text-kl-ink">
                <x-notifications.bell-icon class="size-5" />
            </span>
            <span class="kl-touch relative inline-flex items-center justify-center gap-1.5 rounded-full border border-kl-border bg-kl-surface px-2 text-kl-ink">
                <x-notifications.bell-icon class="size-5" />
                <span class="rounded-lg bg-kl-accent px-1.5 py-0.5 text-xs font-bold tabular-nums text-kl-on-accent">3</span>
            </span>
        </x-ui.card>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <x-ui.card :title="__('design.kit.checklist')" class="space-y-3">
            @foreach(['success', 'warning', 'info', 'violet', 'danger', 'neutral'] as $variant)
                <x-ui.tile :title="__('design.kit.setup_task')" :variant="$variant" icon="checkmark-circle">
                    {{ __('design.kit.setup_detail') }}
                </x-ui.tile>
            @endforeach
        </x-ui.card>
        <x-ui.card :title="__('design.kit.progress')" class="space-y-4">
            @foreach(['green', 'blue', 'yellow', 'purple', 'red'] as $color)
                <x-ui.progress :label="__('design.kit.progress')" :value="75" :color="$color" />
            @endforeach
            <x-ui.chart-note id="kit-progress-note" :text="__('design.kit.count_detail')" />
            <div class="flex items-center gap-3">
                <span>{{ __('design.kit.avatar') }}</span>
                <x-ui.avatar initials="KL" />
                <x-ui.avatar :src="asset('assets/images/kidlink-logo.png')" alt="KidLink" size="md" />
            </div>
        </x-ui.card>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <x-ui.card>
            <x-ui.table :columns="$kitColumns" :caption="__('design.kit.records')" is-empty>
                <x-slot:empty>
                    <x-ui.empty-state :message="__('design.kit.empty')">
                        <x-slot:action>
                            <x-ui.button href="#kit-records" variant="secondary" size="sm">{{ __('design.kit.show_requests') }}</x-ui.button>
                        </x-slot:action>
                    </x-ui.empty-state>
                </x-slot:empty>
            </x-ui.table>
        </x-ui.card>
        <div id="kit-child" class="theme-child">
            <x-ui.card class="space-y-3 bg-kl-surface-muted">
                <x-ui.page-header :title="__('design.kit.child_theme')" />
                <div class="flex flex-wrap gap-2">
                    @foreach(array_keys(config('kidlink.theme.topics')) as $topic)
                        <span class="rounded-xl px-3 py-2 text-sm font-semibold" style="background-color: rgb(var(--kl-topic-{{ $topic }}));">
                            {{ __('tutorial_stage.games.'.$topic.'.name') }}
                        </span>
                    @endforeach
                </div>
                <x-ui.empty-state :message="__('design.no_games')" mascot />
                <x-ui.button size="lg"><x-icon name="game-controller" />{{ __('student.play') }}</x-ui.button>
            </x-ui.card>
        </div>
    </div>
</main>
@endsection

@guest
    @push('scripts')
        <script defer src="{{ \App\Support\Asset::v('js/alpine.min.js') }}"></script>
    @endpush
@endguest
