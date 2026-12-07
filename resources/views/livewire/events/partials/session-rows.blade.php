<div class="es-session-rows">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="es-section-title">{{ \App\Constants\SessionConstant::LABEL_SESSIONS }}</h2>
        <button type="button" class="es-btn es-btn-outline" wire:click="addSession">{{ \App\Constants\SessionConstant::LABEL_ADD_SESSION }}</button>
    </div>
    @foreach ($sessions as $index => $session)
        <fieldset class="es-session-row" wire:key="session-row-{{ $prefix }}-{{ $index }}">
            <div class="flex items-center justify-between gap-2">
                <legend class="es-label">{{ \App\Constants\SessionConstant::LABEL_SESSIONS }} {{ $index + 1 }}</legend>
                <button type="button" class="es-btn es-btn-ghost px-3 py-1.5 text-sm" wire:click="removeSession({{ $index }})">{{ \App\Constants\SessionConstant::LABEL_REMOVE_SESSION }}</button>
            </div>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <div class="es-field sm:col-span-2">
                    <label class="es-label" for="{{ $prefix }}-session-title-{{ $index }}">{{ \App\Constants\SessionConstant::LABEL_TITLE }}</label>
                    <input id="{{ $prefix }}-session-title-{{ $index }}" type="text" wire:model="sessions.{{ $index }}.title" class="es-control">
                    @error('sessions.'.$index.'.title') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
                </div>
                <div class="es-field">
                    <label class="es-label" for="{{ $prefix }}-session-speaker-{{ $index }}">{{ \App\Constants\SessionConstant::LABEL_SPEAKER }}</label>
                    <input id="{{ $prefix }}-session-speaker-{{ $index }}" type="text" wire:model="sessions.{{ $index }}.speaker_name" class="es-control">
                </div>
                <div class="es-field">
                    <label class="es-label" for="{{ $prefix }}-session-track-{{ $index }}">{{ \App\Constants\SessionConstant::LABEL_TRACK }}</label>
                    <input id="{{ $prefix }}-session-track-{{ $index }}" type="text" wire:model="sessions.{{ $index }}.track" class="es-control">
                </div>
                <div class="es-field sm:col-span-2">
                    <label class="es-label" for="{{ $prefix }}-session-bio-{{ $index }}">{{ \App\Constants\SessionConstant::LABEL_BIO }}</label>
                    <textarea id="{{ $prefix }}-session-bio-{{ $index }}" wire:model="sessions.{{ $index }}.speaker_bio" rows="2" class="es-control"></textarea>
                </div>
                <div class="es-field">
                    <label class="es-label" for="{{ $prefix }}-session-room-{{ $index }}">{{ \App\Constants\SessionConstant::LABEL_ROOM }}</label>
                    <input id="{{ $prefix }}-session-room-{{ $index }}" type="text" wire:model="sessions.{{ $index }}.room" class="es-control">
                </div>
                <div class="es-field">
                    <label class="es-label" for="{{ $prefix }}-session-capacity-{{ $index }}">{{ \App\Constants\SessionConstant::LABEL_CAPACITY }}</label>
                    <input id="{{ $prefix }}-session-capacity-{{ $index }}" type="number" min="1" wire:model="sessions.{{ $index }}.capacity" class="es-control">
                    @error('sessions.'.$index.'.capacity') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
                </div>
                <div class="es-field">
                    <label class="es-label" for="{{ $prefix }}-session-start-{{ $index }}">{{ \App\Constants\SessionConstant::LABEL_STARTS }}</label>
                    <input id="{{ $prefix }}-session-start-{{ $index }}" type="datetime-local" wire:model="sessions.{{ $index }}.starts_at" class="es-control">
                </div>
                <div class="es-field">
                    <label class="es-label" for="{{ $prefix }}-session-end-{{ $index }}">{{ \App\Constants\SessionConstant::LABEL_ENDS }}</label>
                    <input id="{{ $prefix }}-session-end-{{ $index }}" type="datetime-local" wire:model="sessions.{{ $index }}.ends_at" class="es-control">
                    @error('sessions.'.$index.'.ends_at') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </fieldset>
    @endforeach
</div>
