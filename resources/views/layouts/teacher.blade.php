@extends('layouts.portal')

@section('portal-title', __('page.teacher_dashboard'))
@section('portal-page-title', __('page.dashboard'))

@section('portal-notice')
    @if(session('active_school_year_notice'))
        <x-ui.alert variant="warning" class="mb-4">{{ session('active_school_year_notice') }}</x-ui.alert>
    @endif
@endsection

@section('portal-confirm-script')
    <script src="{{ \App\Support\Asset::v('js/confirm-swal.js') }}"></script>
@endsection
