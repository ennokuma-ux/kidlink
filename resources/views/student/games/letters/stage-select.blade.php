@extends('layouts.app')

@section('title', __('game.letters_stage_title'))
@section('body-class', 'kl-child-shell')
@section('child-shell', '1')

@section('content')
    <x-stage-select game="letters" topic="letters" lang="letters" :tagline="__('letters.tagline')" child-shell
        :levels="$levels" :current-level="$currentLevel ?? 1" :total-score="$totalScore ?? 0" />
@endsection
