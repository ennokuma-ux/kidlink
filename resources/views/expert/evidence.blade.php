@php($evidence = $fact['evidence'])
@if(isset($evidence['source']))
    <p>{{ __('expert.evidence.'.$evidence['source']) }}
        @if(isset($evidence['date']))
            <span class="block">{{ __('expert.on_date', ['date' => $evidence['date']]) }}</span>
        @endif
        @if(isset($evidence['evaluation_id']))
            <a class="underline" href="{{ route('eccd.evaluations.results', $evidence['evaluation_id']) }}">{{ __('expert.record', ['id' => $evidence['evaluation_id']]) }}</a>
        @endif
    </p>
    @if(isset($evidence['previous']))
        <p>{{ __('expert.prior', ['value' => $evidence['previous']['score'], 'date' => $evidence['previous']['date']]) }}</p>
    @endif
    @if(isset($evidence['monitor_due']))
        <p>{{ __('expert.monitor_due', ['date' => $evidence['monitor_due']]) }}</p>
    @endif
    @if(!empty($evidence['marks']) || !empty($evidence['levels']))
        <ul class="list-disc pl-5">
            @foreach($evidence['marks'] ?? [] as $mark)
                <li>{{ $mark['date'] }} · <x-attendance.mark :status="\App\Modules\Attendance\Enums\AttendanceStatus::from($mark['status'])" /> · {{ __('expert.record', ['id' => $mark['sheet_id']]) }}</li>
            @endforeach
            @foreach($evidence['levels'] ?? [] as $level)
                <li>{{ substr($level['created_at'], 0, 10) }} · {{ __('expert.record', ['id' => $level['id']]) }} · {{ $level['score'] }}/{{ $level['total'] + $level['mistakes'] }}</li>
            @endforeach
        </ul>
    @endif
@endif
@foreach($fact['derived_from'] as $origin)
    <p class="font-medium">{{ __('expert.from_rule', ['rule' => $origin['code']]) }} {{ $origin['subject'] }}</p>
    <div class="border-l border-kl-border pl-3">
        @foreach($origin['facts'] as $key => $sourceFact)
            <p>{{ \App\Modules\Expert\Services\RuleText::fact($key) }} · {{ __('expert.actual', ['value' => \App\Modules\Expert\Services\RuleText::value($sourceFact['value'])]) }}</p>
            @include('expert.evidence', ['fact' => $sourceFact])
        @endforeach
    </div>
@endforeach
