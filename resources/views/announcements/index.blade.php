@extends('layouts.announcements')

@section('title', __('announcements.announcements'))
@section('page-title', __('announcements.announcements'))

@php
    $parentBoard = auth()->user()->role === 'parent';
@endphp
@section('page-subtitle', __($parentBoard ? 'parent_ui.announcements_subtitle' : (auth()->user()->role === 'teacher' ? 'announcements.post_updates_description' : 'admin_revision.announcement_sub')))

@section('content')
@php
    $canPost = in_array(auth()->user()->role, ['super_admin', 'admin', 'teacher'], true);
@endphp

@if(auth()->user()->role === 'teacher')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        @if($announcements instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
            <x-ui.badge variant="danger">{{ trans_choice('cdw.active_posts', $announcements->total()) }}</x-ui.badge>
        @endif
        <div class="ml-auto flex flex-wrap gap-2">
            <x-ui.button variant="secondary" :href="route('announcements.archived')">{{ __('cdw.archived') }}</x-ui.button>
            <x-ui.button :href="route('announcements.create')"><x-icon name="megaphone" class="size-4" />{{ __('announcements.new_announcement') }}</x-ui.button>
        </div>
    </div>
@elseif(!$parentBoard)
<div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6 mb-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-kl-ink">{{ __('announcements.announcements') }}</h2>
            <p class="text-sm text-kl-ink-muted mt-1">
                {{ $canPost
                    ? __('announcements.post_updates_description')
                    : __('announcements.updates_from_description') }}
            </p>
        </div>
        @if($canPost)
            <div class="flex flex-wrap items-center gap-2 self-start md:self-auto">
                <a href="{{ route('announcements.archived') }}" class="inline-flex items-center gap-2 border border-kl-border-soft text-kl-ink-muted hover:bg-kl-warning-container px-4 py-2.5 rounded-lg transition font-medium">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                    {{ __('cdw.archived') }}
                </a>
                <a href="{{ route('announcements.create') }}" class="bg-kl-primary hover:bg-kl-primary text-kl-on-primary px-6 py-2.5 rounded-lg transition font-medium">
                    {{ __('announcements.new_announcement_button') }}
                </a>
            </div>
        @endif
    </div>
</div>

@endif

@if(!$canPost && !$parentBoard)
    <div class="bg-kl-background border border-kl-border rounded-xl p-4 mb-6 flex items-start gap-3">
        <svg class="w-5 h-5 text-kl-primary flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <p class="text-sm text-kl-ink-muted">{{ __('announcements.announcements_posted_info') }}</p>
    </div>
@endif

<div @class(['grid items-start gap-6 xl:grid-cols-[minmax(17rem,1fr)_2fr]' => $compose ?? false])>
    @if($compose ?? false)
        <x-ui.card :title="__('announcements.new_announcement')">
            @include('announcements.partials.compose', ['inline' => true])
        </x-ui.card>
    @endif
    <section class="min-w-0 space-y-4">
        @if($compose ?? false)
            <x-ui.page-header :title="__('admin_revision.published_notices')" />
        @endif
    @forelse($announcements as $announcement)
        @php
            $user = auth()->user();
            $isModerator = in_array($user->role, ['super_admin', 'admin'], true);
            // Teachers and admins can archive any announcement; parents never see the button.
            $canArchive = $canPost;
            $isNew = in_array((string) $announcement->id, $unreadAnnouncements, true);
            $authorName = $announcement->author?->full_name ?? __('announcements.removed_account');
            $commentCount = $announcement->comments->count();
            $startOpen = $parentBoard || ($single ?? false) || (int) session('open_announcement') === $announcement->id;
            $tagStyle = $announcement->tagStyle();
            $tagLabel = $announcement->tagLabel();
            $pollInfo = $pollData[$announcement->id] ?? null;
        @endphp
        <article id="announcement-{{ $announcement->id }}" x-data="{ open: @js($startOpen) }"
                 class="rounded-3xl overflow-hidden transition {{ $tagStyle ? 'border-2 '.$tagStyle['card'] : ($parentBoard && $isNew ? 'bg-kl-warning-container border border-kl-brand-yellow' : 'bg-kl-surface border border-kl-border-soft') }}"
                 @unless($tagStyle) :class="open ? 'border-kl-border' : ''" @endunless>
            {{-- The whole announcement is this bar; click it to read the rest --}}
            <div class="flex items-stretch">
                <button type="button" @click="open = !open" :aria-expanded="open.toString()"
                        :title="open ? @js(__('announcements.read_less')) : @js(__('announcements.read_more'))"
                        class="kl-touch kl-focus flex-1 min-w-0 flex items-center gap-3 sm:gap-4 p-4 text-left hover:bg-kl-warning-container transition">
                    @if($parentBoard)
                        <x-ui.badge :variant="$isNew ? 'warning' : 'info'" class="size-12 shrink-0 justify-center"><x-icon name="megaphone" class="size-5" /></x-ui.badge>
                    @else
                        <span class="w-10 h-10 bg-kl-primary rounded-full flex items-center justify-center text-kl-on-primary font-bold text-sm shrink-0">
                            {{ strtoupper(mb_substr($authorName, 0, 1)) }}
                        </span>
                    @endif
                    <span class="flex-1 min-w-0">
                        <span class="mb-1 flex flex-wrap gap-2">
                            <x-ui.badge :variant="$announcement->audience === \App\Modules\Notifications\Enums\AnnouncementAudience::Families ? 'violet' : 'info'">{{ __('notifications.audiences.'.$announcement->audience->value) }}</x-ui.badge>
                            <time class="font-mono text-xs text-kl-ink-muted" datetime="{{ $announcement->created_at?->toIso8601String() }}">{{ $announcement->created_at?->translatedFormat('M j, Y · H:i') }}</time>
                        </span>
                        <span class="flex flex-wrap items-center gap-2 min-w-0">
                            <span class="break-words text-lg font-semibold text-kl-ink">{{ $announcement->title }}</span>
                            @if($tagLabel && $tagStyle)
                                <span class="shrink-0 inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-bold uppercase tracking-wide {{ $tagStyle['badge'] }}">
                                    @if($announcement->tag === 'emergency')
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                                    @endif
                                    {{ $tagLabel }}
                                </span>
                            @endif
                            @if($announcement->is_pinned)
                                <span class="shrink-0 inline-flex items-center gap-1 rounded-full bg-kl-warning-container px-2 py-0.5 text-xs font-bold uppercase tracking-wide text-kl-primary">
                                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16 3a1 1 0 0 1 .7 1.7L15.4 6l.6 5.2 2.2 1.6A1 1 0 0 1 17.6 14.5H13V21a1 1 0 0 1-2 0v-6.5H6.4a1 1 0 0 1-.6-1.7L8 11.2 8.6 6 7.3 4.7A1 1 0 0 1 8 3h8z"/></svg>
                                    {{ __('cdw.announcement_pinned') }}
                                </span>
                            @endif
                            @if($pollInfo)
                                <span class="shrink-0 inline-flex items-center gap-1 rounded-full bg-kl-info-container px-2 py-0.5 text-xs font-bold uppercase tracking-wide text-kl-primary">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 19V6m6 13V10M3 19V13m18 6V3"/></svg>
                                    {{ __('cdw.announcement_poll') }}
                                </span>
                            @endif
                            @if($isNew)
                                <x-ui.badge variant="danger">{{ __('cdw.announcement_unread') }}</x-ui.badge>
                            @endif
                            @if($commentCount)
                                <span class="shrink-0 inline-flex items-center gap-1 rounded-full bg-kl-surface-muted px-2 py-0.5 text-xs font-semibold text-kl-ink-muted">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h8M8 14h5m-9 6l3-3h11a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v14z"/></svg>
                                    {{ $commentCount }}
                                </span>
                            @endif
                        </span>
                        <span class="block text-xs text-kl-ink-muted mt-0.5 truncate">
                            {{ $authorName }}
                            @if($announcement->author)
                                &middot; {{ __($announcement->author->role === 'admin' ? 'admin_ui.super_admin' : 'admin_ui.'.$announcement->author->role) }}
                            @endif
                            &middot; <time datetime="{{ $announcement->created_at?->toIso8601String() }}">{{ $announcement->created_at?->diffForHumans() }}</time>
                        </span>
                        <span x-show="!open" class="block text-sm text-kl-ink-muted mt-1 truncate">{{ $announcement->body }}</span>
                    </span>
                    <svg class="w-5 h-5 shrink-0 text-kl-ink-muted transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>

                @if($canArchive)
                    <form method="POST" action="{{ route('announcements.pin', $announcement) }}" class="shrink-0 flex items-center px-1 border-l border-kl-border-soft">
                        @csrf @method('PUT')
                        <button type="submit" title="{{ $announcement->is_pinned ? __('cdw.announcement_unpin') : __('cdw.announcement_pin_to_top') }}" aria-label="{{ $announcement->is_pinned ? __('cdw.announcement_unpin') : __('cdw.announcement_pin_to_top') }}"
                                aria-pressed="{{ $announcement->is_pinned ? 'true' : 'false' }}"
                                class="kl-touch kl-focus inline-flex items-center justify-center gap-1.5 px-2 py-2 rounded-full text-sm font-semibold transition {{ $announcement->is_pinned ? 'bg-kl-warning-container text-kl-primary hover:bg-kl-border' : 'text-kl-ink-muted hover:bg-kl-surface-muted' }}">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" aria-hidden="true" @if($announcement->is_pinned) fill="currentColor" stroke="none" @else fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" @endif><path d="M16 3a1 1 0 0 1 .7 1.7L15.4 6l.6 5.2 2.2 1.6A1 1 0 0 1 17.6 14.5H13V21a1 1 0 0 1-2 0v-6.5H6.4a1 1 0 0 1-.6-1.7L8 11.2 8.6 6 7.3 4.7A1 1 0 0 1 8 3h8z"/></svg>
                            <span class="hidden sm:inline">{{ $announcement->is_pinned ? __('cdw.announcement_unpin') : __('cdw.announcement_pin') }}</span>
                        </button>
                    </form>
                    <form method="POST" action="{{ route('announcements.archive', $announcement) }}"
                          data-confirm="{{ __('cdw.announcement_archive_confirmation') }}" data-confirm-title="{{ __('cdw.announcement_archive_title') }}"
                          data-confirm-yes="{{ __('cdw.announcement_archive') }}" data-confirm-no="{{ __('announcements.cancel') }}"
                          class="shrink-0 flex items-center px-1 border-l border-kl-border-soft">
                        @csrf @method('PUT')
                        <button type="submit" title="{{ __('cdw.announcement_archive') }}" aria-label="{{ __('cdw.announcement_archive') }}"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold text-kl-ink-muted hover:bg-kl-surface-muted transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                            <span class="hidden sm:inline">{{ __('cdw.announcement_archive') }}</span>
                        </button>
                    </form>
                @endif
            </div>

            {{-- Full message and the conversation under it --}}
            <div x-show="open" x-cloak style="display:none;" class="px-5 pb-5 pt-4 border-t border-kl-border-soft {{ $parentBoard ? 'sm:px-7 sm:pb-7' : '' }}">
                <p class="text-sm text-kl-ink whitespace-pre-line leading-relaxed">{{ $announcement->body }}</p>

                @if($pollInfo)
                    @include('announcements.partials.poll', ['announcement' => $announcement, 'data' => $pollInfo, 'canVote' => true])
                @endif

                <div class="mt-5 pt-4 border-t border-dashed border-kl-border-soft">
                    <h4 class="text-sm font-semibold text-kl-ink mb-3">
                        {{ __('announcements.comments') }}
                        <span class="text-kl-ink-muted font-normal">({{ $commentCount }})</span>
                    </h4>

                    <div class="space-y-3">
                        @forelse($announcement->comments as $comment)
                            @php
                                $commentAuthor = $comment->author?->full_name ?? __('announcements.removed_account');
                                $canRemoveComment = $comment->user_id === $user->id || $announcement->author_id === $user->id || $isModerator;
                            @endphp
                            <div class="flex items-start gap-3">
                                <span class="w-8 h-8 rounded-full bg-kl-primary text-kl-on-primary text-xs font-bold flex items-center justify-center shrink-0">{{ strtoupper(mb_substr($commentAuthor, 0, 1)) }}</span>
                                <div class="flex-1 min-w-0 rounded-xl bg-kl-surface-muted px-4 py-2.5">
                                    <p class="text-xs text-kl-ink-muted">
                                        <span class="font-semibold text-kl-ink">{{ $commentAuthor }}</span>
                                        @if($comment->author) &middot; {{ __($comment->author->role === 'admin' ? 'admin_ui.super_admin' : 'admin_ui.'.$comment->author->role) }} @endif
                                        &middot; {{ $comment->created_at?->diffForHumans() }}
                                    </p>
                                    <p class="text-sm text-kl-ink mt-1 whitespace-pre-line break-words">{{ $comment->body }}</p>
                                </div>
                                @if($canRemoveComment)
                                    <form method="POST" action="{{ route('announcements.comments.destroy', [$announcement, $comment]) }}"
                                          data-confirm="{{ __('announcements.remove_comment_confirm') }}" data-confirm-title="{{ __('announcements.remove_comment_title') }}"
                                          data-confirm-yes="{{ __('announcements.remove') }}" data-confirm-no="{{ __('announcements.cancel') }}" class="shrink-0">
                                        @csrf @method('DELETE')
                                        <button type="submit" title="{{ __('announcements.remove_comment') }}" aria-label="{{ __('announcements.remove_comment') }}"
                                                class="kl-touch kl-focus rounded-full text-kl-ink-muted hover:text-kl-danger hover:bg-kl-danger-container transition">&times;</button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-kl-ink-muted">{{ __('announcements.no_comments') }}</p>
                        @endforelse
                    </div>

                    <form method="POST" action="{{ route('announcements.comments.store', $announcement) }}" class="mt-4 flex flex-col sm:flex-row gap-2">
                        @csrf
                        <textarea name="body" aria-label="{{ __('announcements.add_comment_placeholder') }}" rows="2" maxlength="1000" required placeholder="{{ __('announcements.add_comment_placeholder') }}"
                                  class="kl-control flex-1 rounded-2xl border border-kl-border-soft px-3 py-2 text-sm focus:ring-2 focus:ring-kl-primary outline-none resize-y"></textarea>
                        <button type="submit" class="self-end sm:self-stretch px-5 py-2 rounded-lg bg-kl-primary text-kl-on-primary text-sm font-semibold hover:bg-kl-primary transition">{{ __('announcements.post_comment') }}</button>
                    </form>
                </div>
            </div>
        </article>
    @empty
        <div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-12 text-center">
            <svg class="w-12 h-12 mx-auto mb-4 text-kl-border-soft" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
            <p class="text-kl-ink-muted">{{ __('announcements.no_announcements_yet') }}</p>
            @if($canPost)
                <a href="{{ route('announcements.create') }}" class="inline-block mt-4 text-kl-primary hover:text-kl-primary font-medium text-sm">{{ __('announcements.post_the_first_one') }}</a>
            @endif
        </div>
    @endforelse
    @unless($single ?? false)
        <x-school-year.pagination :paginator="$announcements" />
    @endunless
    </section>
</div>
@endsection
