@extends('layouts.portal')

@section('portal-title', __('page.announcements'))
@section('portal-page-title', __('page.announcements'))
@section('portal-success-title', 'announcements.success')
@section('portal-error-title', 'announcements.oops')
@section('portal-info-title', 'announcements.success')
@section('portal-force-flash', '1')

@section('portal-confirm-script')
    <script src="{{ \App\Support\Asset::v('js/confirm-swal.js') }}"></script>
@endsection
