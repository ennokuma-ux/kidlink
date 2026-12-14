@extends('layouts.app')

@section('title', __('game.colors_stage_title'))
@section('body-class', 'kl-child-shell')
@section('child-shell', '1')

@section('content')
    <x-stage-select game="colors" topic="colors" lang="colors" child-shell
        :levels="$levels" :current-level="$currentLevel ?? 1" :total-score="$totalScore ?? 0" />
@endsection
