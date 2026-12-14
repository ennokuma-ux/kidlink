@php
    $columns = [__('eccd_checklist.date'), __('attendance.status')];
    if ($showArrival ?? false) {
        $columns[] = __('attendance.arrival_time');
    }
@endphp
<x-ui.table :columns="$columns" :caption="$caption" :is-empty="$records->isEmpty()">
    <x-slot:empty><x-ui.empty-state :message="$emptyMessage ?? __('parent_ui.no_attendance_recent')" /></x-slot:empty>
    @foreach($records as $record)
        <tr>
            <x-ui.table-cell :label="$columns[0]">
                <time datetime="{{ $record->date->toDateString() }}">{{ $record->date->translatedFormat('M j, Y') }}</time>
            </x-ui.table-cell>
            <x-ui.table-cell :label="$columns[1]">
                <x-attendance.mark :status="$record->recordedStatus()" />
                @if($record->corrected_at)
                    <x-ui.badge variant="info">{{ __('attendance.corrected') }}</x-ui.badge>
                @endif
            </x-ui.table-cell>
            @if($showArrival ?? false)
                <x-ui.table-cell :label="$columns[2]" mono>
                    @if($record->arrival_time)
                        <time>{{ substr($record->arrival_time, 0, 5) }}</time>
                    @endif
                </x-ui.table-cell>
            @endif
        </tr>
    @endforeach
</x-ui.table>
