@extends('layouts.eventsphere')

@section('title', \App\Constants\UiConstant::LABEL_LEADERBOARD.' · '.\App\Constants\AppConstant::APP_NAME)

@section('content')
    <livewire:gamification.leaderboard />
@endsection
