<div class="es-qr-modal">
    @forelse ($items as $item)
        <section class="es-qr-modal-card">
            <livewire:attendance.rotating-attendance-qr
                :registration-id="$item->registrationId"
                :key="'admin-qr-'.$item->registrationId"
            />
            <p class="es-qr-modal-status">{{ $item->statusLabel }}</p>
        </section>
    @empty
        <p class="es-qr-modal-empty">{{ \App\Constants\QrConstant::LABEL_QR_EMPTY }}</p>
    @endforelse
</div>
