@extends('layouts.eventsphere')

@section('title', \App\Constants\UiConstant::LABEL_DASHBOARD.' · '.\App\Constants\AppConstant::APP_NAME)

@section('content')
    @php
        $user = auth()->user();
        $isOrganizer = $user && (
            $user->hasRole(\App\Constants\RoleConstant::ROLE_ORGANIZER)
            || $user->hasRole(\App\Constants\RoleConstant::ROLE_ADMIN)
        );
        $organizerView = $isOrganizer && request()->query('view') !== 'participant';
    @endphp

    @if ($isOrganizer)
        <div class="mx-auto max-w-7xl px-4 pt-8 sm:px-6 lg:px-8">
            <div class="es-segment">
                <a
                    href="{{ route(\App\Constants\RouteConstant::DASHBOARD, ['view' => 'organizer']) }}"
                    class="{{ $organizerView ? 'is-active' : '' }}"
                    wire:navigate
                >Organizer</a>
                <a
                    href="{{ route(\App\Constants\RouteConstant::DASHBOARD, ['view' => 'participant']) }}"
                    class="{{ ! $organizerView ? 'is-active' : '' }}"
                    wire:navigate
                >Participant</a>
            </div>
        </div>
    @endif

    @if ($organizerView)
        <livewire:dashboard.organizer-dashboard />
    @else
        <livewire:dashboard.participant-dashboard />
    @endif
@endsection
