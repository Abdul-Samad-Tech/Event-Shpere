<button {{ $attributes->merge(['type' => 'submit', 'class' => 'es-btn es-btn-primary']) }}>
    {{ $slot }}
</button>
