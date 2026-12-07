@extends('layouts.eventsphere')

@section('title', 'Edit '.$event->title.' · '.\App\Constants\AppConstant::APP_NAME)

@section('content')
    <livewire:events.edit-event-form :event="$event" />
@endsection
