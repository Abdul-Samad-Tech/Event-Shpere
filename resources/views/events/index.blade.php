@extends('layouts.eventsphere')

@section('title', \App\Constants\AppConstant::APP_NAME.' · Events')

@section('content')
    <livewire:events.browse-events />
@endsection
