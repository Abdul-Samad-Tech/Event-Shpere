@extends('layouts.eventsphere')

@section('title', 'QR Scanner · '.\App\Constants\AppConstant::APP_NAME)

@section('content')
    <livewire:attendance.qr-scanner :event="$event" />
@endsection
