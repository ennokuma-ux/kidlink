@extends('layouts.app')

@section('title', __('game.shapes_bingo_stage_title'))
@section('body-class', 'kl-child-shell')
@section('child-shell', '1')

@section('content')
    <x-stage-select game="shapes-bingo" topic="shapes" lang="shapes_bingo" child-shell
        :levels="$levels" :current-level="$currentLevel ?? 1" :total-score="$totalScore ?? 0" />
@endsection
