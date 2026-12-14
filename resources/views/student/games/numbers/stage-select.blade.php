@extends('layouts.app')

@section('title', __('game.numbers_stage_title'))
@section('body-class', 'kl-child-shell')
@section('child-shell', '1')

@section('content')
    <x-stage-select game="numbers" topic="numbers" lang="numbers" child-shell
        :levels="$levels" :current-level="$currentLevel ?? 1" :total-score="$totalScore ?? 0" />
@endsection
