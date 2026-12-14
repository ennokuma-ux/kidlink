@extends('layouts.parent')

@section('title', __('interventions.title'))
@section('page-title', __('interventions.title'))
@section('page-subtitle', $child->name)

@section('content')
<div class="space-y-6">
    <x-parent.banner :title="$child->name" variant="info">
        <x-slot:avatar><x-ui.avatar :student="$child" size="md" /></x-slot:avatar>
        <x-slot:action>
            <x-ui.button variant="secondary" :href="route('parent.children.show', $child)">{{ __('profiling.my_child') }}</x-ui.button>
        </x-slot:action>
    </x-parent.banner>
    @forelse($messages as $message)
        <x-ui.card class="flex items-start gap-4">
            <x-ui.badge variant="violet" class="size-11 shrink-0 justify-center"><x-icon name="notepad" class="size-5" /></x-ui.badge>
            <div class="min-w-0 space-y-2 break-words">
                <time datetime="{{ $message->created_at->toIso8601String() }}" class="font-mono text-sm text-kl-ink-muted">{{ $message->created_at->translatedFormat('M j, Y') }}</time>
                <p class="font-semibold">{{ __($message->messageKey(), array_filter($message->messageParameters($child->first_name))) }}</p>
                @if($message->note)
                    <p class="whitespace-pre-wrap">{{ $message->note }}</p>
                @endif
            </div>
        </x-ui.card>
    @empty
        <x-ui.card><x-ui.empty-state :message="__('interventions.empty')" /></x-ui.card>
    @endforelse
    <x-school-year.pagination :paginator="$messages" />
</div>
@endsection
