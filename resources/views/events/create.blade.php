@extends('layouts.eventsphere')

@section('title', \App\Constants\UiConstant::LABEL_CREATE_EVENT.' · '.\App\Constants\AppConstant::APP_NAME)

@section('content')
    <livewire:events.create-event-form />
@endsection
