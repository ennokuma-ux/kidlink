@extends('layouts.admin')

@section('title', __('nav.my_settings'))
@section('page-title', __('nav.my_settings'))

@section('content')
<div class="space-y-6">
    <x-settings.language-card />
</div>
@endsection
