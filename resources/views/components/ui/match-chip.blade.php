{{--
    Usage: <x-ui.match-chip :percent="72" :reason="$fitReason" />
    Renders nothing when percent is null (guests / no signal).
--}}
@props(['percent' => null, 'reason' => null])

@if ($percent !== null)
    <span {{ $attributes->merge(['class' => 'es-chip es-chip-plain es-match-chip']) }} @if ($reason) title="{{ $reason }}" @endif>
        {{ __(
            \App\Constants\UiConstant::LABEL_MATCH,
            ['percent' => (int) $percent]
        ) }}
    </span>
@endif
