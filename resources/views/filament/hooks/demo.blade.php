@php
    $tourRole = session('product_tour');
    $showTour = is_string($tourRole)
        && $tourRole === \App\Constants\RoleConstant::ROLE_ADMIN;
    if ($showTour) {
        session()->forget('product_tour');
    }
@endphp

@if (config('app.demo_mode'))
    <div class="es-demo-ribbon es-demo-ribbon--filament" role="note">{{ __('Demo mode — you are looking at sample data.') }}</div>
@endif

@if ($showTour)
    <x-ui.product-tour role="admin" :steps="\App\Constants\ProductTourConstant::steps(\App\Constants\RoleConstant::ROLE_ADMIN)" />
@endif
