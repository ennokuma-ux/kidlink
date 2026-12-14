<section class="rounded-2xl border border-kl-border-soft bg-kl-surface p-5 shadow-sm">
    <div class="mb-4">
        <h2 class="text-lg font-semibold text-kl-ink">{{ __('analytics.individual_analytics') }}</h2>
        <p class="mt-1 text-sm text-kl-ink-muted">{{ __('analytics.student_search_hint') }}</p>
    </div>

    <form method="GET" action="{{ route('teacher.analytics.individual.index') }}" class="flex flex-col gap-3 sm:flex-row">
        <label for="student-search" class="sr-only">{{ __('analytics.scope_search') }}</label>
        <input
            id="student-search"
            name="q"
            type="search"
            value="{{ request('q') }}"
            placeholder="{{ __('analytics.student_search_placeholder') }}"
            autocomplete="off"
            class="min-w-0 flex-1 rounded-xl border border-kl-border px-4 py-3 text-sm text-kl-ink outline-none transition focus:border-kl-primary focus:ring-2 focus:ring-kl-focus"
        >
        <button
            type="submit"
            class="rounded-xl bg-kl-primary px-5 py-3 text-sm font-semibold text-kl-on-primary transition hover:bg-kl-on-info-container focus:outline-none focus:ring-2 focus:ring-kl-focus"
        >
            {{ __('profiling.search') }}
        </button>
    </form>

    @if (isset($students))
        <div class="mt-5">
            @if ($students->isEmpty())
                <p class="rounded-xl bg-kl-surface-muted px-4 py-3 text-sm text-kl-ink-muted">
                    {{ __('analytics.student_search_empty') }}
                </p>
            @else
                <ul class="divide-y divide-kl-border-soft">
                    @foreach ($students as $student)
                        <li class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="font-medium text-kl-ink">{{ $student->full_name ?? $student->fullname ?? $student->name }}</p>
                                @if (!empty($student->nickname))
                                    <p class="text-sm text-kl-ink-muted">{{ __('profiling.fields.nickname') }}: {{ $student->nickname }}</p>
                                @endif
                            </div>
                            <a
                                href="{{ route('teacher.analytics.individual.show', $student->id) }}"
                                class="inline-flex items-center justify-center rounded-xl border border-kl-border px-4 py-2 text-sm font-semibold text-kl-primary transition hover:bg-kl-info-container"
                            >
                                {{ __('analytics.view_analytics') }}
                            </a>
                        </li>
                    @endforeach
                </ul>
                @if (method_exists($students, 'links'))
                    <div class="mt-4">{{ $students->withQueryString()->links() }}</div>
                @endif
            @endif
        </div>
    @endif
</section>
