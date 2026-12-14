@extends('layouts.teacher')

@section('title', __('page.dashboard'))
@section('page-title', __('page.teacher_dashboard'))
@section('page-subtitle', today()->translatedFormat('l, F j, Y'))

@section('content')
@include('teacher.partials.dashboard-summary')

<x-analytics-scope-select route="teacher.dashboard" :students="$allStudents" :sections="$availableSections"
    :total="$totalStudents" :placements="$sectionLabels" :section-counts="array_column($sectionLegend, 'total', 'label')" paged />
@endsection
