<x-eventsphere-layout>
    <div class="es-page es-page-narrow">
        <x-ui.page-header
            kicker="Account"
            title="Profile"
            lede="Keep your campus identity current and your account secure."
        />

        <div class="space-y-6">
            <x-ui.surface>
                <livewire:profile.update-profile-information-form />
            </x-ui.surface>

            <x-ui.surface>
                <livewire:profile.update-password-form />
            </x-ui.surface>

            <x-ui.surface>
                <livewire:shared.logout-button :key="'logout-profile'" />
            </x-ui.surface>

            <x-ui.surface>
                <livewire:profile.delete-user-form />
            </x-ui.surface>
        </div>
    </div>
</x-eventsphere-layout>
