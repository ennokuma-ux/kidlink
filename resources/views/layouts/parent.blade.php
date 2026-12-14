@extends('layouts.portal')

@section('portal-title', __('page.parent_dashboard'))
@section('portal-page-title', __('page.dashboard'))
@section('portal-force-flash', '1')

@section('portal-page-lock')
    <x-shell.parent-page-lock />
@endsection
