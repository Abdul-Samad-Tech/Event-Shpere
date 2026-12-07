<div
    class="es-page es-page-narrow"
    x-data="qrScanner(@js([
        'eventId' => $event->id,
        'rosterUrl' => $rosterUrl,
        'syncUrl' => $syncUrl,
        'rotationSeconds' => $rotationSeconds,
        'offlineReadyLabel' => $offlineReadyLabel,
        'offlinePendingLabel' => $offlinePendingLabel,
        'gates' => $gates,
        'defaultGate' => $defaultGate,
        'gateStorageKey' => $gateStorageKey,
        'syncLabels' => $syncLabels,
        'teamRosterLabel' => \App\Constants\TeamConstant::MESSAGE_ROSTER,
    ]))"
    x-init="init()"
>
    <div id="es-checkin-flash" class="es-checkin-flash" data-ok-label="{{ $flashOk }}" data-bad-label="{{ $flashBad }}" aria-hidden="true">
        <p class="es-checkin-flash-label" data-flash-label>{{ $flashOk }}</p>
    </div>

    <x-ui.page-header
        kicker="Door ops"
        title="QR check-in"
        :lede="'Scan live rotating tickets for '.$event->title.'. Works offline after the roster caches.'"
    />

    <div class="mt-1 flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-wide">
        <span class="es-chip" :class="online ? 'es-chip-ok' : 'es-chip-coral'">
            <span x-text="online ? 'Online' : 'Offline'"></span>
        </span>
        <span class="es-chip" :class="syncState === 'failed' ? 'es-chip-coral' : 'es-chip-ok'" x-text="syncText()"></span>
        <span class="es-chip" x-show="pendingCount > 0" x-cloak>
            <span x-text="pendingCount"></span>
        </span>
    </div>

    <div class="es-field mt-4">
        <label class="es-label" for="scan-gate">{{ $gateLabel }}</label>
        <select id="scan-gate" class="es-control" x-model="gate" @change="storeGate()">
            <template x-for="(label, id) in gates" :key="id">
                <option :value="id" x-text="label"></option>
            </template>
        </select>
    </div>

    @if ($toastMessage !== '')
        <div
            x-data
            x-init="
                window.esToast?.({
                    icon: @js($toastType === 'success' ? 'success' : ($toastType === 'warning' ? 'warning' : 'error')),
                    title: @js($toastMessage),
                    timer: 2800
                });
                if (@js($toastType) === 'success') {
                    window.EventSphereCheckin?.celebrate?.();
                }
                $wire.set('toastMessage', '');
            "
        ></div>
    @endif

    <x-ui.surface class="mt-8">
        <div id="qr-reader" class="mx-auto w-full max-w-md overflow-hidden rounded-2xl"></div>
        <p class="mt-3 text-center text-xs text-slate-500" x-text="statusText"></p>
    </x-ui.surface>

    @if ($roster !== null)
        <section class="es-team-roster" aria-label="{{ \App\Constants\TeamConstant::LABEL_ROSTER }}">
            <h2 class="es-section-title">{{ $roster['name'] }}</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\TeamConstant::LABEL_ROSTER }}</p>
            <ul class="es-team-roster-list">
                @foreach ($roster['members'] as $member)
                    <li>
                        @if ($member['registered'] && ! $member['checked_in'])
                            <label class="es-team-roster-row">
                                <input type="checkbox" value="{{ $member['user_id'] }}" wire:model="presentMemberIds" class="es-team-check">
                                <span>{{ $member['name'] }}</span>
                            </label>
                        @else
                            <p class="es-team-roster-row">
                                <span>{{ $member['name'] }}</span>
                                <span class="es-chip">{{ $member['checked_in'] ? \App\Constants\TeamConstant::LABEL_CHECKED_IN : \App\Constants\TeamConstant::LABEL_NOT_REGISTERED }}</span>
                            </p>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="mt-4 flex flex-wrap gap-2">
                <button type="button" class="es-btn es-btn-primary" wire:click="checkInPresent">{{ \App\Constants\TeamConstant::LABEL_CHECK_IN_PRESENT }}</button>
                <button type="button" class="es-btn es-btn-outline" wire:click="closeRoster">{{ \App\Constants\TeamConstant::LABEL_CLOSE_ROSTER }}</button>
            </div>
        </section>
    @endif

    <div class="es-field mt-6">
        <label class="es-label" for="scan-payload">Or paste rotating payload</label>
        <div class="flex gap-2">
            <input id="scan-payload" type="text" x-model="manualHash" class="es-control" placeholder="ES1....">
            <button type="button" @click="submitManual()" class="es-btn es-btn-primary shrink-0">Check in</button>
        </div>
    </div>

    <div wire:loading class="mt-4">
        <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Block" class="h-12 w-full" />
        <p class="sr-only">Verifying…</p>
    </div>
</div>

@script
<script>
    Alpine.data('qrScanner', (config) => {
        const kit = window.EventSphereCheckin;

        return {
            scanning: false,
            statusText: 'Starting camera…',
            manualHash: '',
            scanner: null,
            lastHash: '',
            lastAt: 0,
            online: navigator.onLine,
            rosterItems: [],
            pendingCount: 0,
            gates: config.gates,
            gate: config.defaultGate,
            syncState: 'ready',

            async init() {
                window.addEventListener('online', () => {
                    this.online = true;
                    this.syncQueue();
                });
                window.addEventListener('offline', () => {
                    this.online = false;
                });
                const storedGate = window.localStorage.getItem(config.gateStorageKey);

                if (storedGate && Object.prototype.hasOwnProperty.call(this.gates, storedGate)) {
                    this.gate = storedGate;
                }

                await this.hydrateRoster();
                await this.refreshPending();
                await this.startCamera();
            },

            async startCamera() {
                try {
                    const Html5Qrcode = await window.loadHtml5Qrcode();
                    this.scanner = new Html5Qrcode('qr-reader');
                    await this.scanner.start(
                        { facingMode: 'environment' },
                        { fps: 8, qrbox: { width: 220, height: 220 } },
                        (decoded) => this.onScan(decoded),
                        () => {}
                    );
                    this.scanning = true;
                    this.statusText = this.online
                        ? 'Point the camera at a live rotating QR.'
                        : 'Offline mode: local Tap & Go is armed.';
                } catch (error) {
                    this.statusText = 'Camera access failed. Use manual payload entry.';
                }
            },

            async hydrateRoster() {
                try {
                    const response = await fetch(config.rosterUrl, {
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': kit.csrfToken(),
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (!response.ok) {
                        throw new Error('roster');
                    }

                    const payload = await response.json();
                    this.rosterItems = payload.items ?? [];
                    await kit.saveRoster(config.eventId, payload);
                } catch (error) {
                    const cached = await kit.loadRoster(config.eventId);
                    this.rosterItems = cached?.items ?? [];
                }
            },

            async onScan(decoded) {
                const now = Date.now();
                if (decoded === this.lastHash && now - this.lastAt < 4000) {
                    return;
                }
                this.lastHash = decoded;
                this.lastAt = now;
                await this.processPayload(decoded);
            },

            async submitManual() {
                const value = this.manualHash.trim();
                if (value === '') {
                    return;
                }
                this.manualHash = '';
                await this.processPayload(value);
            },

            async processPayload(raw) {
                const local = await kit.verifyLocal(raw, this.rosterItems, config.rotationSeconds, 1);

                const teamScan = local.ok && local.item.teamId;

                if (teamScan) {
                    this.statusText = config.teamRosterLabel;
                } else if (local.ok) {
                    kit.flashCheckIn(true);
                    this.statusText = local.item.displayName + (local.reason === 'duplicate' ? ' already in.' : ' — green light.');

                    if (local.reason === 'fresh') {
                        await kit.enqueueCheckIn({
                            attendanceId: local.item.attendanceId,
                            payload: local.payload,
                            scannedAtUtc: kit.isoUtcNow(),
                            gate: this.gate,
                        });
                        this.rosterItems = this.rosterItems.map((item) => (
                            item.attendanceId === local.item.attendanceId
                                ? { ...item, checkedIn: true }
                                : item
                        ));
                        await this.refreshPending();
                    }
                } else {
                    kit.flashCheckIn(false);
                }

                if (this.online) {
                    $wire.checkIn(raw, this.gate);
                    if (! teamScan) {
                        await this.syncQueue();
                    }
                } else if (local.ok && local.reason === 'fresh' && ! teamScan) {
                    this.syncState = 'waiting';
                    this.statusText = config.offlinePendingLabel;
                }
            },

            storeGate() {
                window.localStorage.setItem(config.gateStorageKey, this.gate);
            },

            syncText() {
                return config.syncLabels[this.syncState] || config.syncLabels.ready;
            },

            async syncQueue() {
                const queued = await kit.pendingCheckIns();
                if (queued.length === 0 || !this.online) {
                    return;
                }

                try {
                    const response = await fetch(config.syncUrl, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': kit.csrfToken(),
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            items: queued.map((row) => ({
                                attendanceId: row.attendanceId,
                                payload: row.payload,
                                scannedAtUtc: row.scannedAtUtc,
                                gate: row.gate || this.gate,
                            })),
                        }),
                    });

                    if (!response.ok) {
                        this.syncState = 'failed';

                        return;
                    }

                    await kit.clearCheckIns(queued.map((row) => row.id));
                    await this.refreshPending();
                    this.syncState = this.pendingCount > 0 ? 'waiting' : 'done';
                } catch (error) {
                    this.syncState = 'failed';
                }
            },

            async refreshPending() {
                const queued = await kit.pendingCheckIns();
                this.pendingCount = queued.length;

                if (this.pendingCount > 0 && this.syncState !== 'failed') {
                    this.syncState = 'waiting';
                }

                if (this.pendingCount === 0 && this.syncState === 'waiting') {
                    this.syncState = 'ready';
                }
            },
        };
    });
</script>
@endscript
