@php
    $snapshot = $row->rule_snapshot;
    $pending = $row->status === \App\Modules\Expert\Enums\RecommendationStatus::Pending;
@endphp
<x-ui.card>
    <div class="flex flex-wrap items-start gap-3">
        <x-ui.avatar :student="$row->student" />
        <div class="min-w-0 flex-1 space-y-2">
            <p class="font-semibold">{{ $row->student->name }}</p>
            <h3 class="font-semibold">{{ $snapshot['code'] }} · {{ \App\Modules\Expert\Services\RuleText::localized($snapshot['name']) }}</h3>
            <div class="flex flex-wrap gap-2">
                <x-records.label :token="\App\Support\RecordColors::token('severity', $row->severity->value)">{{ __('expert.severity.'.$row->severity->value) }}</x-records.label>
                <x-ui.badge :variant="$snapshot['status'] === 'draft' ? 'warning' : 'info'">{{ __('expert.rule_status.'.$snapshot['status']) }}</x-ui.badge>
                <x-ui.badge>{{ __('expert.status.'.$row->status->value) }}</x-ui.badge>
            </div>
            <p>{{ \App\Modules\Expert\Services\RuleText::recommendation($row) }}</p>
            @if($row->section)
                <x-records.label :token="$row->section->color_token">{{ $row->section->display_name }}</x-records.label>
            @endif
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
            @if($row->review_note !== null)
                <p class="whitespace-pre-wrap text-sm">{{ __('expert.note') }} · {{ $row->review_note }}</p>
            @endif
            @if($pending && ($reviewable ?? false))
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
            @elseif(($reviewable ?? false) && $row->status === \App\Modules\Expert\Enums\RecommendationStatus::Accepted)
                @if($row->intervention_share_exists)
                    <x-ui.badge variant="success">{{ __('interventions.shared') }}</x-ui.badge>
                @else
                    <x-ui.confirm variant="primary" :title="__('interventions.tell_guardians')" :verb="__('interventions.tell_guardians')"
                        :consequence="__('interventions.note_help')" :action="route('teacher.recommendations.share', $row)" />
                @endif
            @endif
        </div>
    </div>
</x-ui.card>
