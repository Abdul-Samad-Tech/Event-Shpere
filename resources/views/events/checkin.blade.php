@extends('layouts.eventsphere')

@section('title', 'Check-ins · '.\App\Constants\AppConstant::APP_NAME)

@section('content')
    <livewire:attendance.check-in-list :event="$event" />
@endsection
