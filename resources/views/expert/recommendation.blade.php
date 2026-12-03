@php
    $statuses = \App\Modules\Expert\Enums\RecommendationStatus::class;
    $snapshot = $row->rule_snapshot;
    $reviewable = $reviewable ?? false;
    $pending = $row->status === $statuses::Pending;
    $accepted = $row->status === $statuses::Accepted;
    $followed = $row->status === $statuses::FollowedUp;
    $tokens = $row->facts_snapshot['tokens'] ?? [];
    $area = $tokens['domain'] ?? $tokens['topic'] ?? null;
    $steps = ['noticed', 'why', 'todo', 'decide', 'follow_up'];
@endphp
<x-ui.card>
    <article class="flex flex-wrap items-start gap-3" aria-labelledby="recommendation-{{ $row->id }}">
        <x-ui.avatar :student="$row->student" />
        <div class="min-w-0 flex-1 space-y-3">
            <div class="space-y-1">
                <p class="font-semibold">{{ $row->student->name }}</p>
                <h3 id="recommendation-{{ $row->id }}" class="text-lg font-bold">{{ \App\Modules\Expert\Services\RuleText::localized($snapshot['name']) }}</h3>
                <p class="text-sm">{{ \App\Modules\Expert\Services\RuleGuide::meaning($snapshot['code'], $snapshot['name']) }}</p>
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span class="rounded border border-kl-border px-2 py-0.5 text-xs font-semibold text-kl-ink-muted" title="{{ __('expert.code_tag', ['code' => $snapshot['code']]) }}">{{ $snapshot['code'] }}</span>
                    <x-records.label :token="\App\Support\RecordColors::token('severity', $row->severity->value)">{{ __('expert.severity.'.$row->severity->value) }}</x-records.label>
                    <x-ui.badge :variant="$snapshot['status'] === 'draft' ? 'warning' : 'info'">{{ __('expert.rule_status.'.$snapshot['status']) }}</x-ui.badge>
                    <x-ui.badge>{{ __('expert.status.'.$row->status->value) }}</x-ui.badge>
                    @if($row->section)
                        <x-records.label :token="$row->section->color_token">{{ $row->section->display_name }}</x-records.label>
                    @endif
                </div>
            </div>
            <ol class="space-y-3">
                @foreach($steps as $index => $step)
                    <li class="flex gap-3" data-step="{{ $step }}">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-kl-surface-muted text-sm font-bold text-kl-primary"
                            aria-label="{{ __('expert.step_number', ['number' => $index + 1]) }}">{{ $index + 1 }}</span>
                        <div class="min-w-0 flex-1 space-y-1">
                            <p class="font-semibold">{{ __('expert.steps.'.$step) }}</p>
                            @switch($step)
                                @case('noticed')
                                    <ul class="list-disc space-y-1 pl-5 text-sm">
                                        @if($area !== null)
                                            <li>{{ $area }}</li>
                                        @endif
                                        @foreach($snapshot['conditions']['all'] as $condition)
                                            <li>{{ \App\Modules\Expert\Services\RuleText::fact($condition['fact']) }}: {{ \App\Modules\Expert\Services\RuleText::value($row->facts_snapshot['conditions'][$condition['fact']]['value']) }}</li>
                                        @endforeach
                                    </ul>
                                    @break
                                @case('why')
                                    <details class="text-sm">
                                        <summary class="kl-touch kl-focus cursor-pointer font-semibold">{{ __('expert.why') }}</summary>
                                        <ul class="space-y-3">
                                            @foreach($snapshot['conditions']['all'] as $condition)
                                                @php($fact = $row->facts_snapshot['conditions'][$condition['fact']])
                                                <li>
                                                    <p class="font-medium">{{ \App\Modules\Expert\Services\RuleText::condition($condition) }}</p>
                                                    <p>{{ __('expert.actual', ['value' => \App\Modules\Expert\Services\RuleText::value($fact['value'])]) }}</p>
                                                    @include('expert.evidence', ['fact' => $fact])
                                                </li>
                                            @endforeach
                                        </ul>
                                    </details>
                                    @break
                                @case('todo')
                                    <p>{{ \App\Modules\Expert\Services\RuleText::recommendation($row) }}</p>
                                    @break
                                @case('decide')
                                    @if($pending && $reviewable)
                                        <p class="text-sm text-kl-ink-muted">{{ __('expert.decision_pending') }}</p>
                                        <div class="flex flex-wrap gap-2">
                                            @foreach(['accept' => false, 'dismiss' => true] as $verb => $required)
                                                <x-ui.confirm :title="__('expert.'.$verb)" :consequence="__('expert.'.$verb.'_help')"
                                                    :verb="__('expert.'.$verb)" :variant="$required ? 'danger' : 'success'"
                                                    :action="route('teacher.recommendations.'.$verb, $row)">
                                                    <x-ui.field :id="$verb.'-note-'.$row->id" name="review_note" :label="__('expert.note')" as="textarea"
                                                        :maxlength="config('kidlink.expert.review_note_max')" :required="$required" />
                                                    @unless($required)
                                                        <input type="hidden" name="share" value="0">
                                                        <label class="flex items-center gap-2 text-sm font-semibold">
                                                            <input type="checkbox" name="share" value="1" class="kl-focus accent-kl-accent" @checked(old('share', '1'))>
                                                            {{ __('interventions.tell_guardians') }}
                                                        </label>
                                                        <p class="text-sm text-kl-ink-muted">{{ __('interventions.note_help') }}</p>
                                                    @endunless
                                                </x-ui.confirm>
                                            @endforeach
                                        </div>
                                    @elseif($pending)
                                        <p class="text-sm text-kl-ink-muted">{{ __('expert.decision_pending') }}</p>
                                    @else
                                        <p class="text-sm">{{ __('expert.decision_made', ['status' => __('expert.status.'.$row->status->value), 'date' => ($row->reviewed_at ?? $row->resolved_at)?->toDateString()]) }}</p>
                                        @if($row->review_note !== null)
                                            <p class="whitespace-pre-wrap text-sm">{{ __('expert.note') }}: {{ $row->review_note }}</p>
                                        @endif
                                        @if($reviewable && ($accepted || $followed))
                                            @if($row->intervention_share_exists)
                                                <x-ui.badge variant="success">{{ __('interventions.shared') }}</x-ui.badge>
                                            @else
                                                <x-ui.confirm variant="primary" :title="__('interventions.tell_guardians')" :verb="__('interventions.tell_guardians')"
                                                    :consequence="__('interventions.note_help')" :action="route('teacher.recommendations.share', $row)" />
                                            @endif
                                        @endif
                                    @endif
                                    @break
                                @case('follow_up')
                                    @if($followed)
                                        <p class="text-sm">{{ __('expert.follow_up_done', ['date' => $row->followed_up_at?->toDateString()]) }}</p>
                                        @if($row->follow_up_note !== null)
                                            <p class="whitespace-pre-wrap text-sm">{{ __('expert.follow_up_note') }}: {{ $row->follow_up_note }}</p>
                                        @endif
                                    @elseif($accepted && $reviewable)
                                        <x-ui.confirm variant="primary" :title="__('expert.follow_up')" :verb="__('expert.follow_up')"
                                            :consequence="__('expert.follow_up_help')" :action="route('teacher.recommendations.follow-up', $row)">
                                            <x-ui.field :id="'follow-up-note-'.$row->id" name="follow_up_note" :label="__('expert.follow_up_note')" as="textarea"
                                                :maxlength="config('kidlink.expert.review_note_max')" />
                                        </x-ui.confirm>
                                    @elseif($pending || $accepted)
                                        <p class="text-sm text-kl-ink-muted">{{ __('expert.follow_up_waiting') }}</p>
                                    @else
                                        <p class="text-sm text-kl-ink-muted">{{ __('expert.follow_up_closed') }}</p>
                                    @endif
                                    @break
                            @endswitch
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </article>
</x-ui.card>
