@props(['student'])

@php($backToChildren = auth()->user()?->role === 'super_admin')
<div class="flex flex-wrap items-center gap-3">
<x-ui.button size="sm" variant="ghost" :href="route($backToChildren ? 'admin.children.index' : 'teacher.accounts.index')" data-back-button>
    <x-icon name="arrow-back" class="size-4" />{{ __($backToChildren ? 'profiling.back_to_children' : 'profiling.back_to_accounts') }}
</x-ui.button>
<nav class="flex flex-wrap gap-2" aria-label="{{ __('profiling.child_profile') }}">
    @foreach([
        'children.show' => 'profiling.child_profile',
        'children.guardians.index' => 'profiling.guardians',
        'children.enrollments.index' => 'enrollment.history',
        'children.attendance' => 'profiling.attendance',
        'children.eccd' => 'profiling.eccd',
    ] as $routeName => $label)
        <x-ui.button :href="route($routeName, $student)" :variant="request()->routeIs($routeName) ? 'primary' : 'secondary'"
            size="sm" :aria-current="request()->routeIs($routeName) ? 'page' : null">{{ __($label) }}</x-ui.button>
    @endforeach
</nav>
</div>
