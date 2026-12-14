@extends('layouts.announcements')

@section('title', __('announcements.new_announcement'))
@section('page-title', __('announcements.new_announcement_title'))
@section('page-subtitle', __('admin_revision.announcement_sub'))

@section('content')
    <x-ui.card :title="__('announcements.new_announcement')" class="mx-auto max-w-3xl">
        @include('announcements.partials.compose')
    </x-ui.card>
@endsection
