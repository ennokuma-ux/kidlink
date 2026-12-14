<ul class="space-y-2">
    @forelse($calendar as $day)
        <li class="flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-kl-table-head p-3">
            <div class="min-w-0">
                <p class="break-words font-semibold">{{ $day->title }}</p>
                <x-ui.badge>{{ __('school_year.calendar_types.'.$day->type->value) }}</x-ui.badge>
            </div>
            <time class="font-mono text-sm" datetime="{{ $day->date }}">{{ $day->date }}</time>
            @if($calendarActions)
                <div class="flex w-full flex-wrap gap-2">
                    <x-ui.button size="sm" variant="secondary" :href="route('admin.school-years.calendar.edit', [$year, $day])">{{ __('school_year.edit') }}</x-ui.button>
                    <x-ui.confirm variant="secondary" :title="__('school_year.confirm.calendar_title', ['title' => $day->title])"
                        :consequence="__('school_year.confirm.calendar_consequence')" :verb="__('school_year.delete_calendar_day')"
                        :action="route('admin.school-years.calendar.destroy', [$year, $day])" method="DELETE" />
                </div>
            @endif
        </li>
    @empty
        <li><x-ui.empty-state :message="__('school_year.empty_calendar')" icon="flag" /></li>
    @endforelse
</ul>
