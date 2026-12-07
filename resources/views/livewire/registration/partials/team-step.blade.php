<div class="es-team-step mt-4" id="event-team">
    @if ($team === null)
        <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ \App\Constants\TeamConstant::LABEL_FORM_HELP }}</p>
        <div class="es-field mt-4">
            <label class="es-label" for="team-name">{{ \App\Constants\TeamConstant::LABEL_TEAM_NAME }}</label>
            <input id="team-name" type="text" wire:model="teamName" maxlength="{{ \App\Constants\TeamConstant::NAME_MAX }}" class="es-control" required>
            @error('teamName') <p class="mt-1 text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
        </div>
        <button type="button" class="es-btn es-btn-primary mt-4" wire:click="createTeam">
            {{ \App\Constants\TeamConstant::LABEL_CREATE }}
        </button>
    @else
        <p class="font-display text-lg text-navy-900 dark:text-teal-50">{{ $team->name }}</p>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
            {{ \App\Constants\TeamConstant::LABEL_MEMBERS }}
            {{ $team->members->count() }} / {{ $event->team_size_max }}
        </p>
        <ul class="es-team-members">
            @foreach ($team->members as $member)
                <li class="es-team-member">
                    <span>{{ $member->user?->name }}</span>
                    @if ((int) $member->user_id === (int) $team->leader_id)
                        <span class="es-chip">{{ \App\Constants\TeamConstant::LABEL_LEADER }}</span>
                    @elseif ($isTeamLeader && $removalOpen)
                        <button type="button" class="es-team-remove" wire:click="removeMember({{ (int) $member->user_id }})">
                            {{ \App\Constants\TeamConstant::LABEL_REMOVE }}
                        </button>
                    @endif
                </li>
            @endforeach
        </ul>
        @if ($isTeamLeader && $inviteUrl)
            <div class="es-team-invite">
                <p class="es-label">{{ \App\Constants\TeamConstant::LABEL_INVITE }}</p>
                <p class="es-team-link">{{ $inviteUrl }}</p>
                <button
                    type="button"
                    class="es-btn es-btn-outline mt-3"
                    x-data="{ copied: false }"
                    @click="navigator.clipboard.writeText(@js($inviteUrl)); copied = true"
                >
                    <span x-text="copied ? @js(\App\Constants\TeamConstant::LABEL_COPIED) : @js(\App\Constants\TeamConstant::LABEL_COPY)">{{ \App\Constants\TeamConstant::LABEL_COPY }}</span>
                </button>
                @if ($inviteQr)
                    <div class="es-team-qr" role="img" aria-label="{{ \App\Constants\TeamConstant::LABEL_INVITE }}">{!! $inviteQr !!}</div>
                @endif
            </div>
            @if ($teamReady)
                <button type="button" class="es-btn es-btn-primary mt-4" wire:click="registerTeam">
                    {{ \App\Constants\TeamConstant::LABEL_REGISTER_TEAM }}
                </button>
            @endif
        @else
            <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\TeamConstant::LABEL_WAITING }}</p>
        @endif
    @endif
</div>
