@props(['student'])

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
