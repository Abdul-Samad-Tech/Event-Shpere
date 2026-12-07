@php($roleTabs = \App\Constants\HomeConstant::roles())

<section class="es-home-roles" aria-labelledby="home-roles-title">
    <p class="es-kicker">{{ __(
        \App\Constants\HomeConstant::LABEL_ROLES_KICKER
    ) }}</p>
    <h2 id="home-roles-title" class="es-section-title mt-2">
        {{ __(
            \App\Constants\HomeConstant::LABEL_ROLES_TITLE
        ) }}
    </h2>

    <div
        class="es-roles-tabs mt-8"
        x-data="{
            active: @js($roleTabs[0]['id']),
            focusTab(dir) {
                const tabs = [...this.$el.querySelectorAll('.es-roles-tab')];
                const i = tabs.indexOf(document.activeElement);
                const next = tabs[(i + dir + tabs.length) % tabs.length];
                next.focus();
                this.active = next.id.replace('role-tab-', '');
            }
        }"
    >
        <div
            class="es-roles-tablist"
            role="tablist"
            aria-label="{{ __(\App\Constants\HomeConstant::LABEL_ROLES_TITLE) }}"
            @keydown.right.prevent="focusTab(1)"
            @keydown.left.prevent="focusTab(-1)"
            @keydown.down.prevent="focusTab(1)"
            @keydown.up.prevent="focusTab(-1)"
        >
            @foreach ($roleTabs as $role)
                <button
                    type="button"
                    class="es-roles-tab"
                    role="tab"
                    id="role-tab-{{ $role['id'] }}"
                    :aria-selected="active === @js($role['id']) ? 'true' : 'false'"
                    :tabindex="active === @js($role['id']) ? 0 : -1"
                    aria-controls="role-panel-{{ $role['id'] }}"
                    @click="active = @js($role['id'])"
                >{{ __($role['label']) }}</button>
            @endforeach
        </div>

        @foreach ($roleTabs as $role)
            <div
                class="es-roles-panel"
                role="tabpanel"
                id="role-panel-{{ $role['id'] }}"
                aria-labelledby="role-tab-{{ $role['id'] }}"
                x-show="active === @js($role['id'])"
                x-cloak
            >
                <div class="es-roles-copy">
                    <p class="es-roles-desc">{{ __($role['desc']) }}</p>
                    <ul class="es-roles-bullets">
                        @foreach ($role['bullets'] as $bullet)
                            <li>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                {{ __($bullet) }}
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ route($role['ctaRoute']) }}" class="es-btn es-btn-outline es-roles-cta">
                        {{ __($role['cta']) }} <span aria-hidden="true">→</span>
                    </a>
                </div>
                <div class="es-roles-mock es-roles-mock-{{ $role['id'] }}" aria-hidden="true">
                    <span class="es-roles-mock-orb"></span>
                    <span class="es-roles-mock-card">
                        <span class="es-roles-mock-line es-roles-mock-line-lg"></span>
                        <span class="es-roles-mock-line"></span>
                        <span class="es-roles-mock-line es-roles-mock-line-sm"></span>
                        <span class="es-roles-mock-chips">
                            <span></span><span></span><span></span>
                        </span>
                    </span>
                </div>
            </div>
        @endforeach
    </div>
</section>
