@extends('layouts.parent')

@section('title', __('profiling.my_child'))
@section('page-title', __('profiling.my_child'))

@section('content')
<div class="space-y-6">
    <x-school-year.feedback />
    @if($students->isEmpty())
        <x-ui.card><x-ui.empty-state :message="__('profiling.empty_children')" /></x-ui.card>
    @else
        <x-ui.card :title="__('parent_ui.choose_child')">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach($students as $student)
                    <a href="{{ route('parent.children.show', $student) }}" class="kl-focus flex items-center gap-3 rounded-2xl border border-kl-border-soft bg-kl-info-container p-4 text-kl-on-info-container hover:brightness-95">
                        <x-ui.avatar :student="$student" size="md" />
                        <span class="min-w-0 flex-1 break-words font-semibold">{{ $student->name }}</span>
                        <x-icon name="arrow-forward" class="size-4 shrink-0" />
                    </a>
                @endforeach
            </div>
            <x-school-year.pagination :paginator="$students" />
        </x-ui.card>
    @endif
</div>
@endsection
