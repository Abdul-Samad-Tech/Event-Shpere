@extends('layouts.eventsphere')

@section('title', \App\Constants\UiConstant::LABEL_VERIFY_CERTIFICATE.' · '.\App\Constants\AppConstant::APP_NAME)

@section('content')
    <livewire:certificates.verify-certificate :code="$code ?? null" />
@endsection
