@extends('layouts.announcements')

@section('title', __('Archived announcements'))
@section('page-title', __('Archived announcements'))

@section('content')
<div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6 mb-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-kl-ink">{{ __('Archived announcements') }}</h2>
            <p class="text-sm text-kl-ink-muted mt-1">{{ __('Announcements taken off the board. Only teachers and admins can see this list.') }}</p>
        </div>
        <a href="{{ route('announcements.index') }}" class="inline-flex items-center gap-2 border border-kl-border-soft text-kl-ink-muted hover:bg-kl-warning-container px-4 py-2.5 rounded-lg transition font-medium self-start md:self-auto">
            &larr; {{ __('Back to announcements') }}
        </a>
    </div>
</div>

<div class="space-y-4">
    @forelse($announcements as $announcement)
        @php
            $authorName = $announcement->author?->full_name ?? __('announcements.removed_account');
            $archiverName = $announcement->archiver?->full_name ?? __('announcements.removed_account');
            $commentCount = $announcement->comments->count();
            $tagStyle = $announcement->tagStyle();
            $pollInfo = $pollData[$announcement->id] ?? null;
        @endphp
        <article id="announcement-{{ $announcement->id }}" x-data="{ open: false }" class="bg-kl-surface rounded-3xl border border-kl-border-soft overflow-hidden">
            <button type="button" @click="open = !open" :aria-expanded="open.toString()"
                    class="w-full flex items-center gap-3 sm:gap-4 p-4 text-left hover:bg-kl-warning-container transition">
                <span class="w-10 h-10 bg-kl-ink-muted rounded-full flex items-center justify-center text-kl-on-primary font-bold text-sm shrink-0">
                    {{ strtoupper(mb_substr($authorName, 0, 1)) }}
                </span>
                <span class="flex-1 min-w-0">
                    <span class="flex items-center gap-2 min-w-0">
                        <span class="font-semibold text-kl-ink truncate">{{ $announcement->title }}</span>
                        <span class="shrink-0 rounded-full bg-kl-surface-muted px-2 py-0.5 text-xs font-semibold text-kl-ink-muted">{{ __('Archived') }}</span>
                        @if($tagStyle)
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-bold uppercase tracking-wide {{ $tagStyle['badge'] }}">{{ $announcement->tagLabel() }}</span>
                        @endif
                        @if($pollInfo)
                            <span class="shrink-0 rounded-full bg-kl-info-container px-2 py-0.5 text-xs font-bold uppercase tracking-wide text-kl-primary">{{ __('Poll') }}</span>
                        @endif
                        @if($commentCount)
                            <span class="shrink-0 rounded-full bg-kl-surface-muted px-2 py-0.5 text-xs font-semibold text-kl-ink-muted">{{ $commentCount }} {{ __('announcements.comments') }}</span>
                        @endif
                    </span>
                    <span class="block text-xs text-kl-ink-muted mt-0.5 truncate">
                        {{ $authorName }} &middot; {{ __('posted') }} {{ $announcement->created_at?->format('M j, Y') }}
                        &middot; {{ __('archived') }} {{ $announcement->archived_at?->format('M j, Y') }} {{ __('by') }} {{ $archiverName }}
                    </span>
                </span>
                <svg class="w-5 h-5 shrink-0 text-kl-ink-muted transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <div x-show="open" x-cloak style="display:none;" class="px-5 pb-5 pt-4 border-t border-kl-border-soft">
                <p class="text-sm text-kl-ink whitespace-pre-line leading-relaxed">{{ $announcement->body }}</p>

                @if($pollInfo)
                    @include('announcements.partials.poll', ['announcement' => $announcement, 'data' => $pollInfo, 'canVote' => false])
                @endif

                @if($commentCount)
                    <div class="mt-5 pt-4 border-t border-dashed border-kl-border-soft space-y-3">
                        <h4 class="text-sm font-semibold text-kl-ink">{{ __('announcements.comments') }} <span class="text-kl-ink-muted font-normal">({{ $commentCount }})</span></h4>
                        @foreach($announcement->comments as $comment)
                            @php $commentAuthor = $comment->author?->full_name ?? __('announcements.removed_account'); @endphp
                            <div class="flex items-start gap-3">
                                <span class="w-8 h-8 rounded-full bg-kl-primary text-kl-on-primary text-xs font-bold flex items-center justify-center shrink-0">{{ strtoupper(mb_substr($commentAuthor, 0, 1)) }}</span>
                                <div class="flex-1 min-w-0 rounded-xl bg-kl-surface-muted px-4 py-2.5">
                                    <p class="text-xs text-kl-ink-muted"><span class="font-semibold text-kl-ink">{{ $commentAuthor }}</span> &middot; {{ $comment->created_at?->diffForHumans() }}</p>
                                    <p class="text-sm text-kl-ink mt-1 whitespace-pre-line break-words">{{ $comment->body }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </article>
    @empty
        <div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-12 text-center">
            <p class="text-kl-ink-muted">{{ __('No archived announcements.') }}</p>
        </div>
    @endforelse
</div>
<x-school-year.pagination :paginator="$announcements" />
@endsection
