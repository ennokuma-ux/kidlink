@php
    $guardianRows = old('guardians', $draftGuardians);
    $initialGuardians = collect(is_array($guardianRows) ? $guardianRows : [])->filter(fn ($row) => is_array($row))
        ->take(config('kidlink.profiling.guardian_limit'))->values()
        ->map(fn (array $row, int $index) => ['key' => $index] + $row)->all();
    $minimumGuardians = ($allowEmpty ?? false) ? 0 : 1;
    $initialGuardians = $initialGuardians ?: ($minimumGuardians ? [['key' => 0, 'is_primary' => true]] : []);
    $optionsByField = [
        'relationship' => \App\Modules\Profiling\Enums\GuardianRelationship::cases(),
        'occupational_status' => \App\Modules\Profiling\Enums\OccupationalStatus::cases(),
        'educational_attainment' => \App\Modules\Profiling\Enums\EducationalAttainment::cases(),
    ];
@endphp

<div class="space-y-4" x-data="{ rows: @js($initialGuardians), nextKey: {{ count($initialGuardians) }} }">
    <template x-for="(row, index) in rows" x-bind:key="row.key">
        <fieldset class="space-y-4 rounded-xl border border-kl-border p-4">
            <legend class="px-1 text-sm font-semibold">{{ __('profiling.guardian') }}</legend>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach(array_keys(\App\Modules\Profiling\GuardianRules::profile()) as $field)
                    @continue($field === 'is_primary')
                    <div class="space-y-1.5">
                        <label class="text-sm font-semibold" x-bind:for="'req-guardian-'+row.key+'-{{ $field }}'">{{ __('profiling.fields.'.$field) }}</label>
                        @if(isset($optionsByField[$field]))
                            <x-ui.select x-bind:id="'req-guardian-'+row.key+'-{{ $field }}'" x-model="row.{{ $field }}"
                                x-bind:name="'guardians['+index+'][{{ $field }}]'" :required="$field === 'relationship'">
                                <option value="">{{ __('profiling.placeholder') }}</option>
                                @foreach($optionsByField[$field] as $option)
                                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                                @endforeach
                            </x-ui.select>
                        @else
                            <x-ui.input x-bind:id="'req-guardian-'+row.key+'-{{ $field }}'" x-model="row.{{ $field }}"
                                x-bind:name="'guardians['+index+'][{{ $field }}]'" :required="in_array($field, ['first_name', 'last_name', 'contact'], true)"
                                :type="match ($field) { 'date_of_birth' => 'date', 'login_email' => 'email', 'contact' => 'tel', default => 'text' }" />
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <label class="flex items-center gap-2 text-sm font-semibold">
                    <input class="kl-focus size-4 accent-kl-accent" type="checkbox" value="1"
                        x-bind:name="'guardians['+index+'][is_primary]'" x-bind:checked="Boolean(Number(row.is_primary))"
                        x-on:change="row.is_primary = $event.target.checked">
                    {{ __('profiling.primary_guardian') }}
                </label>
                <x-ui.button type="button" size="sm" variant="secondary" x-show="rows.length > {{ $minimumGuardians }}" x-on:click="rows.splice(index, 1)">
                    {{ __('profiling.remove_guardian_row') }}
                </x-ui.button>
            </div>
        </fieldset>
    </template>
    <x-ui.button type="button" variant="secondary" size="sm" x-show="rows.length < {{ config('kidlink.profiling.guardian_limit') }}"
        x-on:click="rows.push({ key: nextKey++ })">{{ __('profiling.additional_guardian') }}</x-ui.button>
</div>
