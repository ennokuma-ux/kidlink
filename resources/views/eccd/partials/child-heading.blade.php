<div class="flex min-w-0 items-center gap-3">
    <x-ui.avatar :student="$student" size="md" />
    <x-ui.page-header :title="$student->name" :subtitle="$subtitle ?? null" class="flex-1" />
</div>
