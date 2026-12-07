@props([
    'variant' => \App\Enums\SkeletonVariant::Line,
])

@php
    $resolved = $variant instanceof \App\Enums\SkeletonVariant
        ? $variant
        : (\App\Enums\SkeletonVariant::tryFrom((string) $variant) ?? \App\Enums\SkeletonVariant::Line);

    $variantClass = match ($resolved) {
        \App\Enums\SkeletonVariant::Line => 'es-skeleton--line',
        \App\Enums\SkeletonVariant::Block => 'es-skeleton--block',
        \App\Enums\SkeletonVariant::Circle => 'es-skeleton--circle',
        \App\Enums\SkeletonVariant::Cover => 'es-skeleton--cover',
    };
@endphp

<div {{ $attributes->class(['es-skeleton', $variantClass]) }} aria-hidden="true"></div>
