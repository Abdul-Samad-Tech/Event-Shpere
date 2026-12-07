@props([
    'variant' => \App\Constants\BrandConstant::VARIANT_NAV,
])

@php
    $variantClass = match ($variant) {
        \App\Constants\BrandConstant::VARIANT_FOOTER => 'es-brand-logo--footer',
        \App\Constants\BrandConstant::VARIANT_HERO => 'es-brand-logo--hero',
        \App\Constants\BrandConstant::VARIANT_AUTH => 'es-brand-logo--auth',
        \App\Constants\BrandConstant::VARIANT_MARK => 'es-brand-logo--mark',
        default => 'es-brand-logo--nav',
    };
@endphp

<span {{ $attributes->class(['es-brand-logo-wrap']) }}>
    <img
        src="{{ asset(\App\Constants\BrandConstant::LOGO_WEBP_PATH) }}"
        alt="{{ \App\Constants\BrandConstant::LOGO_ALT }}"
        width="{{ \App\Constants\BrandConstant::LOGO_WIDTH }}"
        height="{{ \App\Constants\BrandConstant::LOGO_HEIGHT }}"
        loading="eager"
        decoding="async"
        fetchpriority="high"
        class="es-brand-logo {{ $variantClass }}"
    >
</span>
