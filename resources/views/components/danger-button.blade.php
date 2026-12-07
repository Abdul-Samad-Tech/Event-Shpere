<button {{ $attributes->merge(['type' => 'submit', 'class' => 'es-btn bg-coral-700 text-white shadow-lg shadow-coral-950/20 hover:bg-coral-600']) }}>
    {{ $slot }}
</button>
