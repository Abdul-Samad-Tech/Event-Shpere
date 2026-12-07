@extends('layouts.eventsphere')

@section('title', $event->title.' · '.\App\Constants\AppConstant::APP_NAME)

@section('content')
    <livewire:events.show-event :event="$event" />
@endsection
