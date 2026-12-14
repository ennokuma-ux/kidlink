<div class="grid gap-3 sm:grid-cols-2 2xl:grid-cols-3">
    @forelse($sections as $section)
        @php
            $variant = match ($section->color_token) {
            'section-younger' => 'info',
            'section-older' => 'violet',
            default => 'neutral',
        };
        @endphp
        <x-ui.tile :title="$section->display_name" :variant="$variant" class="h-full">
            <p class="mt-1 text-sm">{{ __('school_year.age_range', ['min' => $section->age_min_months, 'max' => $section->age_max_months]) }}</p>
            <p class="text-sm">{{ $section->teacher?->full_name ?? __('school_year.unassigned') }}</p>
            @if($section->teacher && ! $section->teacher->is_active)
                <x-ui.badge variant="warning">{{ __('school_year.archived_cdw') }}</x-ui.badge>
            @endif
            <dl class="mt-2 space-y-1 text-sm">
                <div class="flex flex-wrap gap-x-2"><dt>{{ __('admin_revision.enrolled_children') }}</dt><dd class="font-mono">{{ $section->enrollments_count }}</dd></div>
                <div class="flex flex-wrap gap-x-2"><dt>{{ __('school_year.fields.session') }}</dt><dd>{{ $section->session ? __('school_year.sessions.'.$section->session->value) : __('school_year.unspecified') }}</dd></div>
                <div class="flex flex-wrap gap-x-2"><dt>{{ __('school_year.fields.capacity') }}</dt><dd>{{ $section->capacity ?? __('school_year.unspecified') }}</dd></div>
            </dl>
            @if($sectionActions)
                <div class="mt-3 flex flex-wrap gap-2">
                    <x-ui.button size="sm" variant="secondary" :href="route('admin.school-years.sections.edit', [$year, $section])">{{ __('school_year.edit') }}</x-ui.button>
                    <x-ui.confirm variant="secondary" :title="__('school_year.confirm.section_title', ['name' => $section->display_name])"
                        :consequence="__('school_year.confirm.section_consequence')" :verb="__('school_year.delete_section')"
                        :action="route('admin.school-years.sections.destroy', [$year, $section])" method="DELETE" />
                </div>
            @endif
        </x-ui.tile>
    @empty
        <x-ui.empty-state :message="__('school_year.empty_sections')" icon="grid" />
    @endforelse
</div>
