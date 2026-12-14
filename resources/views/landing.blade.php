@extends('layouts.app')

@section('title', __('landing.title'))
@section('needs-alpine', 'true')

@section('content')
<header class="navbar sticky top-0 z-20 border-b border-kl-border bg-kl-surface"
    x-data="{ menuOpen: false }" x-on:click.outside="menuOpen = false"
    x-on:keydown.escape="if (menuOpen) { menuOpen = false; $refs.menuButton.focus(); }">
    <div class="mx-auto flex min-h-20 max-w-[100rem] items-center justify-between gap-2 px-3 sm:px-8 xl:grid xl:grid-cols-[1fr_auto_1fr]">
        <a href="{{ route('home') }}" class="kl-touch kl-focus inline-flex w-fit items-center gap-1.5 rounded-full text-lg font-semibold tracking-tight sm:gap-3 sm:text-xl">
            <x-brand-logo size="h-8 sm:h-11" aria-hidden="true" />
            {{ __('landing.brand_name') }}
        </a>

        <nav class="hidden items-center gap-5 text-sm font-semibold text-kl-ink-muted xl:flex" aria-label="{{ __('common.main_navigation') }}">
            <a href="#features" class="kl-touch kl-focus inline-flex items-center rounded-full hover:text-kl-primary">{{ __('landing.nav_features') }}</a>
            <a href="#students" class="kl-touch kl-focus inline-flex items-center rounded-full hover:text-kl-primary">{{ __('landing.nav_students') }}</a>
            <a href="#teachers" class="kl-touch kl-focus inline-flex items-center rounded-full hover:text-kl-primary">{{ __('landing.nav_teachers') }}</a>
            <a href="#parents" class="kl-touch kl-focus inline-flex items-center rounded-full hover:text-kl-primary">{{ __('landing.nav_parents') }}</a>
            <a href="#about" class="kl-touch kl-focus inline-flex items-center rounded-full hover:text-kl-primary">{{ __('landing.nav_about') }}</a>
        </nav>

        <div class="flex items-center justify-end gap-1 sm:gap-3">
            <x-lang_switcher segmented />
            <a href="{{ route('login') }}" class="kl-touch kl-focus hidden items-center rounded-full text-sm font-semibold hover:text-kl-primary xl:inline-flex">
                {{ __('landing.login') }}
            </a>
            <x-ui.button :href="route('login')" size="sm" class="whitespace-nowrap sm:!px-6">{{ __('landing.login') }}</x-ui.button>
            <button type="button" id="menuButton" x-ref="menuButton"
                class="menu-button kl-touch kl-focus inline-flex flex-col items-center justify-center gap-1 rounded-full text-kl-ink hover:bg-kl-surface-muted xl:hidden"
                aria-label="{{ __('design.open_menu') }}" aria-expanded="false" aria-controls="mobileNav"
                x-bind:aria-expanded="menuOpen" x-on:click="menuOpen = !menuOpen">
                <span class="h-0.5 w-5 rounded-full bg-current"></span>
                <span class="h-0.5 w-5 rounded-full bg-current"></span>
                <span class="h-0.5 w-5 rounded-full bg-current"></span>
            </button>
        </div>
    </div>

    <nav id="mobileNav" class="mobile-nav absolute inset-x-0 top-full flex flex-col border-y border-kl-border bg-kl-surface px-4 py-2 text-sm font-semibold text-kl-ink-muted xl:hidden"
        aria-label="{{ __('common.main_navigation') }}" x-show="menuOpen" x-cloak x-on:click="if ($event.target.closest('a')) menuOpen = false">
        <a href="#features" class="kl-touch kl-focus flex items-center rounded-full px-3 hover:bg-kl-surface-muted">{{ __('landing.nav_features') }}</a>
        <a href="#students" class="kl-touch kl-focus flex items-center rounded-full px-3 hover:bg-kl-surface-muted">{{ __('landing.nav_students') }}</a>
        <a href="#teachers" class="kl-touch kl-focus flex items-center rounded-full px-3 hover:bg-kl-surface-muted">{{ __('landing.nav_teachers') }}</a>
        <a href="#parents" class="kl-touch kl-focus flex items-center rounded-full px-3 hover:bg-kl-surface-muted">{{ __('landing.nav_parents') }}</a>
        <a href="#about" class="kl-touch kl-focus flex items-center rounded-full px-3 hover:bg-kl-surface-muted">{{ __('landing.nav_about') }}</a>
        <x-ui.button :href="route('login')" size="sm" class="my-2 self-start">{{ __('landing.login') }}</x-ui.button>
    </nav>
</header>

<main id="main">
    <section class="flex items-center justify-center border-b border-kl-border bg-gradient-to-br from-kl-warning-container via-kl-info-container to-kl-danger-container px-4 py-20 text-center lg:min-h-[38.5rem]">
        <div class="mx-auto max-w-[43rem]">
            <div class="mx-auto grid size-14 place-items-center rounded-full border border-kl-border bg-kl-surface" aria-hidden="true">
                <x-brand-logo size="h-7" />
            </div>
            <h1 class="mt-7 text-[clamp(1.875rem,3vw,2.625rem)] font-semibold leading-[1.16] tracking-tight">
                {!! __('landing.hero') !!}
            </h1>
            <p class="mt-7 text-base leading-relaxed text-kl-ink-muted sm:text-lg">{{ __('landing.hero_subtitle') }}</p>
            <x-ui.button :href="route('login')" class="mt-7 !px-8 !py-3">{{ __('landing.get_started') }}</x-ui.button>
        </div>
    </section>

    <section id="features" class="scroll-mt-20 border-b border-kl-border px-4 py-16 sm:px-8 lg:px-[5vw] lg:py-[4.75rem]">
        <div class="mx-auto max-w-[90rem]">
            <div class="mx-auto max-w-[40rem] text-center">
                <span class="text-sm font-semibold text-kl-danger">{{ __('landing.features_tag') }}</span>
                <h2 class="mt-1 text-3xl font-semibold tracking-tight sm:text-[2rem]">{{ __('landing.features_title') }}</h2>
                <p class="mt-2 leading-relaxed text-kl-ink-muted">{{ __('landing.features_subtitle') }}</p>
            </div>

            <div class="mt-9 grid gap-6 sm:grid-cols-2 lg:grid-cols-3 lg:gap-7">
                <x-ui.card class="space-y-4">
                    <span class="grid size-12 place-items-center rounded-[1.25rem] bg-kl-warning-container text-kl-on-warning-container">
                        <x-icon name="game-controller" class="size-5" />
                    </span>
                    <div>
                        <h3 class="text-lg font-semibold">{{ __('landing.feature_gamified_title') }}</h3>
                        <p class="mt-1 leading-relaxed text-kl-ink-muted">{{ __('landing.feature_gamified_body') }}</p>
                    </div>
                </x-ui.card>
                <x-ui.card class="space-y-4">
                    <span class="grid size-12 place-items-center rounded-[1.25rem] bg-kl-info-container text-kl-on-info-container">
                        <x-icon name="grid" class="size-5" />
                    </span>
                    <div>
                        <h3 class="text-lg font-semibold">{{ __('landing.feature_analytics_title') }}</h3>
                        <p class="mt-1 leading-relaxed text-kl-ink-muted">{{ __('landing.feature_analytics_body') }}</p>
                    </div>
                </x-ui.card>
                <x-ui.card class="space-y-4">
                    <span class="grid size-12 place-items-center rounded-[1.25rem] bg-kl-violet-container text-kl-on-violet-container">
                        <x-icon name="lightbulb" class="size-5" />
                    </span>
                    <div>
                        <h3 class="text-lg font-semibold">{{ __('landing.feature_expert_title') }}</h3>
                        <p class="mt-1 leading-relaxed text-kl-ink-muted">{{ __('landing.feature_expert_body') }}</p>
                    </div>
                </x-ui.card>
                <x-ui.card class="space-y-4">
                    <span class="grid size-12 place-items-center rounded-[1.25rem] bg-kl-success-container text-kl-on-success-container">
                        <x-icon name="people" class="size-5" />
                    </span>
                    <div>
                        <h3 class="text-lg font-semibold">{{ __('landing.feature_roles_title') }}</h3>
                        <p class="mt-1 leading-relaxed text-kl-ink-muted">{{ __('landing.feature_roles_body') }}</p>
                    </div>
                </x-ui.card>
                <x-ui.card class="space-y-4">
                    <span class="grid size-12 place-items-center rounded-[1.25rem] bg-kl-danger-container text-kl-on-danger-container">
                        <x-icon name="lock-closed" class="size-5" />
                    </span>
                    <div>
                        <h3 class="text-lg font-semibold">{{ __('landing.feature_secure_title') }}</h3>
                        <p class="mt-1 leading-relaxed text-kl-ink-muted">{{ __('landing.feature_secure_body') }}</p>
                    </div>
                </x-ui.card>
                <x-ui.card class="space-y-4">
                    <span class="grid size-12 place-items-center rounded-[1.25rem] bg-kl-warning-container text-kl-on-warning-container">
                        <x-icon name="megaphone" class="size-5" />
                    </span>
                    <div>
                        <h3 class="text-lg font-semibold">{{ __('landing.feature_updates_title') }}</h3>
                        <p class="mt-1 leading-relaxed text-kl-ink-muted">{{ __('landing.feature_updates_body') }}</p>
                    </div>
                </x-ui.card>
            </div>
        </div>
    </section>

    <section id="about" class="scroll-mt-20 border-b border-kl-border bg-kl-surface-muted px-4 py-16 sm:px-8 lg:px-[5vw] lg:py-[4.75rem]">
        <div class="mx-auto max-w-[90rem]">
            <div class="mx-auto max-w-[40rem] text-center">
                <span class="text-sm font-semibold text-kl-danger">{{ __('landing.about_tag') }}</span>
                <h2 class="mt-1 text-3xl font-semibold tracking-tight sm:text-[2rem]">{{ __('landing.about_title') }}</h2>
                <p class="mt-2 leading-relaxed text-kl-ink-muted">{{ __('landing.about_subtitle') }}</p>
            </div>

            <div class="mt-12 space-y-14 lg:mt-[4.75rem] lg:space-y-[4.75rem]">
                <section id="students" class="grid scroll-mt-24 items-center gap-6 md:grid-cols-2 lg:gap-9">
                    <div class="min-w-0 space-y-3 rounded-3xl border border-kl-brand-yellow bg-kl-warning-container p-4 sm:p-7">
                        <div class="grid grid-cols-2 gap-3 sm:gap-4">
                            <div class="grid justify-items-center gap-2 rounded-2xl border border-kl-border-soft bg-kl-surface p-3 text-lg font-medium sm:p-4">
                                <div class="max-w-full rounded-full border border-kl-border p-1">
                                    <x-mascot mascot="kido" state="happy" :size="102" class="max-w-full [&_img]:filter-none" />
                                </div>
                                <span>{{ __('landing.kido') }}</span>
                            </div>
                            <div class="grid justify-items-center gap-2 rounded-2xl border border-kl-border-soft bg-kl-surface p-3 text-lg font-medium sm:p-4">
                                <div class="max-w-full rounded-full border border-kl-border p-1">
                                    <x-mascot mascot="linka" state="wave" :size="102" class="max-w-full [&_img]:filter-none" />
                                </div>
                                <span>{{ __('landing.linka') }}</span>
                            </div>
                        </div>
                        <p class="text-center text-sm text-kl-on-warning-container">{{ __('mascot.landing_hello') }}</p>
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-kl-border-soft bg-kl-surface px-4 py-2">
                            <span class="text-sm font-semibold">
                                {!! __('landing.playable_games', ['count' => count(\App\Games\GameCatalog::all())]) !!}
                            </span>
                            <x-ui.button :href="route('login')" variant="warning" size="sm">{{ __('landing.play_now') }}</x-ui.button>
                        </div>
                    </div>

                    <div>
                        <x-ui.badge variant="warning" class="uppercase">{{ __('landing.students_tag') }}</x-ui.badge>
                        <h3 class="mt-4 text-2xl font-semibold tracking-tight">{{ __('landing.students_title') }}</h3>
                        <p class="mt-4 leading-relaxed text-kl-ink-muted">{{ __('landing.students_body') }}</p>
                        <a href="{{ route('login') }}" class="kl-touch kl-focus mt-2 inline-flex items-center gap-2 rounded-full font-semibold text-kl-primary hover:underline">
                            {{ __('landing.explore_child_mode') }}
                            <x-icon name="arrow-forward" class="size-4" />
                        </a>
                    </div>
                </section>

                <section id="teachers" class="grid scroll-mt-24 items-center gap-6 md:grid-cols-2 lg:gap-9">
                    <div>
                        <x-ui.badge variant="info" class="uppercase">{{ __('landing.teachers_tag') }}</x-ui.badge>
                        <h3 class="mt-4 text-2xl font-semibold tracking-tight">{{ __('landing.teachers_title') }}</h3>
                        <p class="mt-4 leading-relaxed text-kl-ink-muted">{{ __('landing.teachers_body') }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-x-5">
                            <a href="{{ route('login', ['role' => 'cdw']) }}" class="kl-touch kl-focus inline-flex items-center gap-2 rounded-full font-semibold text-kl-primary hover:underline">
                                {{ __('landing.cdw_sign_in') }}
                                <x-icon name="arrow-forward" class="size-4" />
                            </a>
                            <a href="{{ route('login', ['role' => 'super_admin']) }}" class="kl-touch kl-focus inline-flex items-center rounded-full font-semibold text-kl-ink-muted hover:underline">
                                {{ __('landing.admin_sign_in') }}
                            </a>
                        </div>
                    </div>

                    <div class="space-y-4 rounded-3xl border border-kl-brand-blue bg-kl-info-container p-4 sm:p-7">
                        <x-ui.tile :title="__('landing.preview_attendance')" variant="neutral" icon="calendar" class="!bg-kl-surface" />
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-ui.tile :title="__('landing.preview_eccd')" variant="violet" icon="clipboard" class="!border-kl-border-soft !bg-kl-surface" />
                            <x-ui.tile :title="__('landing.preview_recommendations')" variant="violet" icon="lightbulb" class="!border-kl-border-soft !bg-kl-surface" />
                        </div>
                    </div>
                </section>

                <section id="parents" class="grid scroll-mt-24 items-center gap-6 md:grid-cols-2 lg:gap-9">
                    <div class="space-y-4 rounded-3xl border border-kl-brand-green bg-kl-success-container p-4 sm:p-7">
                        <x-ui.tile :title="__('landing.preview_child_progress')" variant="neutral" icon="checkmark-circle" class="!bg-kl-surface" />
                        <x-ui.tile :title="__('landing.preview_milestones')" variant="neutral" icon="flag" class="!bg-kl-surface" />
                    </div>

                    <div>
                        <x-ui.badge variant="success" class="uppercase">{{ __('landing.parents_tag') }}</x-ui.badge>
                        <h3 class="mt-4 text-2xl font-semibold tracking-tight">{{ __('landing.parents_title') }}</h3>
                        <p class="mt-4 leading-relaxed text-kl-ink-muted">{{ __('landing.parents_body') }}</p>
                        <a href="{{ route('login', ['role' => 'parent']) }}" class="kl-touch kl-focus mt-2 inline-flex items-center gap-2 rounded-full font-semibold text-kl-primary hover:underline">
                            {{ __('landing.parent_sign_in') }}
                            <x-icon name="arrow-forward" class="size-4" />
                        </a>
                    </div>
                </section>
            </div>
        </div>
    </section>

    <section class="border-b border-kl-border bg-gradient-to-r from-kl-success-container via-kl-info-container to-kl-warning-container px-4 py-16 text-center lg:py-[4.75rem]">
        <h2 class="text-3xl font-semibold tracking-tight sm:text-[2rem]">{{ __('landing.cta_title') }}</h2>
        <p class="mx-auto mt-4 max-w-2xl leading-relaxed text-kl-ink-muted">{{ __('landing.cta_subtitle') }}</p>
        <x-ui.button :href="route('login')" class="mt-5 !px-8 !py-3">{{ __('landing.get_started') }}</x-ui.button>
    </section>
</main>

<footer class="bg-kl-surface">
    <div class="mx-auto flex min-h-[4.5rem] max-w-[100rem] flex-wrap items-center justify-between gap-x-5 px-4 py-2 sm:px-8">
        <a href="{{ route('home') }}" class="kl-touch kl-focus inline-flex items-center gap-3 rounded-full text-lg font-semibold tracking-tight">
            <x-brand-logo size="h-8" aria-hidden="true" />
            {{ __('landing.brand_name') }}
        </a>
        <p class="text-sm text-kl-ink-muted">{{ __('landing.footer_tagline', ['year' => date('Y')]) }}</p>
    </div>
</footer>
@endsection
