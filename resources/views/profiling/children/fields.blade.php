@php $prefix ??= ''; @endphp
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @foreach(['last_name', 'first_name', 'middle_name', 'name_extension', 'nickname'] as $field)
        <x-profiling.field :field="$field" :values="$profile" :prefix="$prefix" :required="in_array($field, ['last_name', 'first_name'], true)" />
    @endforeach
    <x-profiling.field field="sex" :values="$profile" :prefix="$prefix" as="select" :options="\App\Modules\Profiling\Enums\StudentSex::cases()" required />
    <x-profiling.field field="date_of_birth" :values="$profile" :prefix="$prefix" type="date" :max="today()->toDateString()" required />
    <x-profiling.field field="birth_registered" :values="$profile" :prefix="$prefix" as="select" :options="[1 => __('profiling.yes'), 0 => __('profiling.no')]" />
    <x-profiling.field field="dominant_hand" :values="$profile" :prefix="$prefix" as="select" :options="\App\Modules\Profiling\Enums\Handedness::cases()" />
    @foreach(['birthplace', 'religion', 'ethnicity', ...array_keys(\App\Modules\Profiling\ChildProfileRules::address())] as $field)
        <x-profiling.field :field="$field" :values="$profile" :prefix="$prefix" />
    @endforeach
</div>
