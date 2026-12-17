<x-profiling.fact-groups :groups="[
    'name' => [
        'last_name' => $student->last_name, 'first_name' => $student->first_name, 'middle_name' => $student->middle_name,
        'name_extension' => $student->name_extension, 'nickname' => $student->nickname,
    ],
    'birth' => [
        'sex' => \App\Modules\Profiling\Enums\StudentSex::tryFrom((string) $student->sex)?->label(),
        'date_of_birth' => $student->date_of_birth?->toDateString(), 'birthplace' => $student->birthplace,
        'birth_registered' => $student->birth_registered === null ? null : __($student->birth_registered ? 'profiling.yes' : 'profiling.no'),
        'dominant_hand' => $student->handLabel(), 'religion' => $student->religion, 'ethnicity' => $student->ethnicity,
    ],
    'address' => [
        'address_street' => $student->address_street, 'address_barangay' => $student->address_barangay,
        'address_city' => $student->address_city, 'address_province' => $student->address_province,
        'address_region' => $student->address_region,
    ],
]" />
@if(filled($student->address) && !array_filter($student->only(array_keys(\App\Modules\Profiling\ChildProfileRules::address()))))
    <div class="text-sm">
        <p class="font-semibold text-kl-ink-muted">{{ __('profiling.legacy_address') }}</p>
        <p class="break-words">{{ $student->address }}</p>
    </div>
@endif
