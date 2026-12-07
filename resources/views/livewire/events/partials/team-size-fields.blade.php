<div class="es-field">
    <p class="es-label">{{ \App\Constants\TeamConstant::LABEL_TEAM_SIZE }}</p>
    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\TeamConstant::HINT_SIZE }}</p>
    <div class="mt-3 grid gap-4 sm:grid-cols-2">
        <div>
            <label class="es-label" for="{{ $prefix }}-team-min">{{ \App\Constants\TeamConstant::LABEL_SIZE_MIN }}</label>
            <input id="{{ $prefix }}-team-min" type="number" min="1" inputmode="numeric" wire:model="team_size_min" class="es-control">
            @error('team_size_min') <p class="mt-1 text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="es-label" for="{{ $prefix }}-team-max">{{ \App\Constants\TeamConstant::LABEL_SIZE_MAX }}</label>
            <input id="{{ $prefix }}-team-max" type="number" min="1" inputmode="numeric" wire:model="team_size_max" class="es-control">
            @error('team_size_max') <p class="mt-1 text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
        </div>
    </div>
    <div class="mt-4">
        <label class="es-label" for="{{ $prefix }}-team-deadline">{{ \App\Constants\TeamConstant::LABEL_DEADLINE }}</label>
        <input id="{{ $prefix }}-team-deadline" type="datetime-local" wire:model="team_deadline_at" class="es-control">
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\TeamConstant::HINT_DEADLINE }}</p>
        @error('team_deadline_at') <p class="mt-1 text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
    </div>
</div>
