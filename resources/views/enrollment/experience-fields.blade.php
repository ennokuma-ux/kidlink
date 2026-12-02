@php
    $experienceKey = $prefix ? $prefix.'.past_eccd_experience' : 'past_eccd_experience';
    $experienceName = $prefix ? $prefix.'[past_eccd_experience]' : 'past_eccd_experience';
    $experiences = old($experienceKey, $values['past_eccd_experience'] ?? []);
    $initialExperience = collect(is_array($experiences) ? $experiences : [])->filter(fn ($entry) => is_array($entry))
        ->filter(fn (array $entry) => array_filter($entry) !== [])->take(config('kidlink.enrollment.experience_limit'))
        ->values()->map(fn (array $entry, int $index) => ['key' => $index] + $entry)->all();
@endphp
<div class="space-y-3" x-data="{ rows: @js($initialExperience), nextKey: {{ count($initialExperience) }} }">
    <template x-if="rows.length === 0">
        <input type="hidden" name="{{ $experienceName }}[0][service]" value="">
    </template>
    <template x-for="(row, index) in rows" x-bind:key="row.key">
        <div class="space-y-2 rounded-xl border border-kl-border p-3">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach(['service_type', 'service', 'from', 'to'] as $field)
                    <div class="space-y-1.5">
                        <label class="text-sm font-semibold" x-bind:for="'experience-'+row.key+'-{{ $field }}'">{{ __('enrollment.fields.'.$field) }}</label>
                        <x-ui.input x-bind:id="'experience-'+row.key+'-{{ $field }}'" x-model="row.{{ $field }}"
                            x-bind:name="'{{ $experienceName }}['+index+'][{{ $field }}]'"
                            :type="in_array($field, ['from', 'to'], true) ? 'date' : 'text'" :required="$field === 'service'" />
                    </div>
                @endforeach
            </div>
            <x-ui.button type="button" size="sm" variant="secondary" x-on:click="rows.splice(index, 1)">
                {{ __('enrollment.remove_experience') }}
            </x-ui.button>
        </div>
    </template>
    <x-ui.button type="button" size="sm" variant="secondary" x-show="rows.length < {{ config('kidlink.enrollment.experience_limit') }}"
        x-on:click="rows.push({ key: nextKey++ })">{{ __('enrollment.add_experience') }}</x-ui.button>
</div>
