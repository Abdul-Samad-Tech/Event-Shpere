<img
    src="{{ asset(\App\Constants\BrandConstant::LOGO_PATH) }}"
    alt="{{ \App\Constants\BrandConstant::LOGO_ALT }}"
    loading="eager"
    decoding="async"
    fetchpriority="high"
    {{ $attributes->class(['es-brand-logo es-brand-logo--nav']) }}
>
