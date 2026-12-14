@php
    $term = $cdwSummary['term'];
    $assignmentOverview = $cdwSummary['assignment'];
    $gameCount = count($assignmentOverview['games']);
@endphp

<section class="mb-7 space-y-7" aria-label="{{ __('cdw.classroom_summary') }}">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat :title="__('dashboard.present_today')" :value="__('cdw.ratio', ['count' => $cdwSummary['present'], 'total' => $cdwSummary['learners']])"
            :subtitle="trans_choice('cdw.excused', $cdwSummary['excused'])"
            :detail="__('cdw.absent_today', ['count' => $cdwSummary['absent']])" variant="success" icon="person" mono
            data-cdw-present />
        <x-ui.stat :title="__('eccd_checklist.title')"
            :value="$term ? __('cdw.ratio', ['count' => $cdwSummary['completed'], 'total' => $cdwSummary['learners']]) : __('cdw.no_value')"
            :subtitle="$term?->label() ?? __('cdw.no_current_term')" icon="checkmark-circle" mono data-cdw-checklists>
            @if($term)
                <x-slot:badge>{{ __('cdw.remaining', ['count' => $cdwSummary['learners'] - $cdwSummary['completed']]) }}</x-slot:badge>
            @endif
        </x-ui.stat>
        <x-ui.stat :title="__('nav.game_assignments')" :subtitle="__('cdw.active_assignments')" :value="$gameCount" variant="violet"
            icon="game-controller" mono>
            @if($assignmentOverview['average'] !== null)
                <x-slot:badge>{{ __('cdw.average_score', ['score' => $assignmentOverview['average']]) }}</x-slot:badge>
            @endif
        </x-ui.stat>
        <x-ui.stat :title="__('expert.title')" :subtitle="__('cdw.pending_review')" :value="$cdwSummary['recommendations']"
            icon="lightbulb" variant="warning" mono data-cdw-recommendations>
            <x-slot:action>
                <x-ui.button variant="warning" size="sm" :href="route('teacher.recommendations.index', ['status' => \App\Modules\Expert\Enums\RecommendationStatus::Pending->value])">
                    {{ __('cdw.review') }}
                </x-ui.button>
            </x-slot:action>
        </x-ui.stat>
    </div>

    <div class="grid items-start gap-7 xl:grid-cols-[minmax(0,1.43fr)_minmax(0,1fr)]">
        <div class="min-w-0 space-y-7">
            <x-ui.card id="cdw-day-plan" :title="__('cdw.today_plan')"
                :subtitle="trans_choice('cdw.planned_activities', $cdwSummary['activities']->total())">
                <x-slot:actions>
                    <x-ui.button variant="secondary" :href="route('teacher.activities.index')">{{ __('cdw.edit_plan') }}</x-ui.button>
                </x-slot:actions>
                <div class="grid gap-3 sm:grid-cols-2">
                    @forelse($cdwSummary['activities'] as $activity)
                        @php($type = \App\Modules\Activities\ActivityType::tryFrom($activity->type))
                        <x-ui.tile :title="$activity->title" :variant="$type?->variant() ?? 'neutral'">
                            <x-slot:eyebrow>
                                <p class="font-mono text-sm">{{ __('cdw.time_range', ['start' => substr($activity->start_time, 0, 5), 'end' => substr($activity->end_time, 0, 5)]) }}</p>
                            </x-slot:eyebrow>
                            <p class="mt-1 text-sm">
                                {{ $type?->label() ?? $activity->type }} &middot;
                                {{ $activity->is_completed ? __('teacher.completed') : __('teacher.pending') }}
                            </p>
                        </x-ui.tile>
                    @empty
                        <x-ui.empty-state :message="__('cdw.no_activities_today')" class="sm:col-span-2" />
                    @endforelse
                </div>
                <x-school-year.pagination :paginator="$cdwSummary['activities']" />
            </x-ui.card>

            <x-ui.card id="cdw-checklist-queue" :title="__('cdw.checklist_queue')">
                <x-slot:actions>
                    @if($term)
                        <x-ui.badge variant="violet">{{ $term->label() }}</x-ui.badge>
                        <x-ui.button variant="secondary" :href="route('teacher.eccd.index')">{{ __('eccd_checklist.title') }}</x-ui.button>
                    @endif
                </x-slot:actions>
                @if($term)
                    <x-ui.table :caption="__('cdw.checklist_queue')" :is-empty="$cdwSummary['queue']->isEmpty()"
                        :columns="[__('cdw.learner'), __('records.section'), __('cdw.checklist_progress'), __('eccd_checklist.status')]">
                        <x-slot:empty><x-ui.empty-state :message="__('eccd_checklist.no_enrollments')" /></x-slot:empty>
                        @foreach($cdwSummary['queue'] as $child)
                            @php($checklist = $cdwSummary['checklists']->get($child->id))
                            <tr>
                                <x-ui.table-cell :label="__('cdw.learner')">
                                    <a href="{{ route('children.eccd', $child) }}" class="kl-touch inline-flex items-center font-semibold text-kl-primary">{{ $child->name }}</a>
                                </x-ui.table-cell>
                                <x-ui.table-cell :label="__('records.section')">{{ $child->section_display }}</x-ui.table-cell>
                                <x-ui.table-cell :label="__('cdw.checklist_progress')" mono>
                                    @include('eccd.partials.current-term-progress')
                                </x-ui.table-cell>
                                <x-ui.table-cell :label="__('eccd_checklist.status')">
                                    @include('eccd.partials.current-term-status')
                                </x-ui.table-cell>
                            </tr>
                        @endforeach
                    </x-ui.table>
                    <x-school-year.pagination :paginator="$cdwSummary['queue']" />
                @else
                    <x-ui.empty-state :message="__('cdw.no_current_term')" />
                @endif
            </x-ui.card>
        </div>

        <div class="min-w-0 space-y-7">
            <x-ui.card :title="__('nav.game_assignments')">
                <x-slot:actions>
                    <x-ui.badge variant="violet">{{ trans_choice('cdw.active_games', $gameCount) }}</x-ui.badge>
                    <x-ui.button variant="secondary" :href="route('teacher.game-assignments.index')">{{ __('cdw.view_games') }}</x-ui.button>
                </x-slot:actions>
                <div class="space-y-2">
                    @forelse(array_slice($assignmentOverview['games'], 0, config('kidlink.dashboard.cdw_game_preview_size')) as $game)
                        <x-ui.tile variant="neutral" :title="$game['name']">
                            @include('teacher.partials.game-assignment-stats')
                        </x-ui.tile>
                    @empty
                        <x-ui.empty-state :message="__('cdw.no_active_games')" />
                    @endforelse
                </div>
            </x-ui.card>

            <x-ui.card :title="__('nav.announcements')">
                <x-slot:actions>
                    <x-ui.button variant="secondary" :href="route('announcements.create')">{{ __('cdw.post_update') }}</x-ui.button>
                </x-slot:actions>
                <ul class="divide-y divide-kl-border-soft">
                    @forelse($cdwSummary['announcements'] as $announcement)
                        <li class="flex items-baseline justify-between gap-3">
                            <a href="{{ route('announcements.show', $announcement) }}" class="kl-touch inline-flex items-center py-1 font-semibold text-kl-primary">{{ $announcement->title }}</a>
                            <time datetime="{{ $announcement->created_at->toDateString() }}" class="shrink-0 font-mono text-sm text-kl-ink-muted">{{ $announcement->created_at->translatedFormat('M j') }}</time>
                        </li>
                    @empty
                        <li><x-ui.empty-state :message="__('cdw.no_announcements')" /></li>
                    @endforelse
                </ul>
            </x-ui.card>
        </div>
    </div>
</section>
