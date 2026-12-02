<x-profiling.field field="relationship" :values="$values" as="select" :options="\App\Modules\Profiling\Enums\GuardianRelationship::cases()" required />
<input type="hidden" name="is_primary" value="0">
<label class="flex items-center gap-2 text-sm font-semibold text-kl-ink">
    <input class="kl-focus size-4 accent-kl-accent" name="is_primary" value="1" type="checkbox" @checked(old('is_primary', $values['is_primary'] ?? false))>
    {{ __('profiling.primary_guardian') }}
</label>
