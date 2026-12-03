@extends('layouts.parent')

@section('title', __('interventions.title'))
@section('page-title', __('interventions.title'))

@section('content')
<div class="mx-auto max-w-3xl space-y-4">
    <x-ui.page-header :title="__('interventions.title')" :subtitle="$child->name">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('parent.children.show', $child)">{{ __('profiling.my_child') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    @forelse($messages as $message)
        <x-ui.card class="space-y-2">
            <p class="text-sm text-kl-ink-muted">{{ $message->created_at->translatedFormat('M j, Y') }}</p>
            <p class="font-semibold">{{ __($message->messageKey(), array_filter($message->messageParameters($child->first_name))) }}</p>
            @if($message->note)<p class="whitespace-pre-wrap break-words">{{ $message->note }}</p>@endif
        </x-ui.card>
    @empty
        <x-ui.empty-state :message="__('interventions.empty')" />
    @endforelse
    <x-school-year.pagination :paginator="$messages" />
</div>
@endsection
