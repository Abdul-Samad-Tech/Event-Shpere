<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Use this matrix to assign privileges to roles. For a single user override, open
                <strong>Users → Privileges</strong> action.
            </p>
        </div>

        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            Role / Permission
                        </th>
                        @foreach ($this->permissions as $permissionKey => $permissionLabel)
                            <th class="px-3 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">
                                {{ $permissionLabel }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($this->roles as $roleName)
                        <tr wire:key="role-row-{{ $roleName }}">
                            <td class="whitespace-nowrap px-4 py-3 text-sm font-semibold capitalize text-gray-900 dark:text-gray-100">
                                {{ $roleName }}
                            </td>
                            @foreach ($this->permissions as $permissionKey => $permissionLabel)
                                <td class="px-3 py-3 text-center">
                                    <button
                                        type="button"
                                        wire:click="toggleCell('{{ $roleName }}', '{{ $permissionKey }}')"
                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border transition
                                            {{ ($matrix[$roleName][$permissionKey] ?? false)
                                                ? 'border-teal-600 bg-teal-600 text-white shadow'
                                                : 'border-gray-300 bg-white text-gray-400 hover:border-teal-400 dark:border-gray-600 dark:bg-gray-800' }}"
                                        title="{{ $roleName }} → {{ $permissionLabel }}"
                                    >
                                        @if ($matrix[$roleName][$permissionKey] ?? false)
                                            <x-filament::icon icon="heroicon-m-check" class="h-5 w-5" />
                                        @else
                                            <span class="text-xs">—</span>
                                        @endif
                                    </button>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex justify-end gap-3">
            <x-filament::button color="gray" wire:click="mount" type="button">
                Reset
            </x-filament::button>
            <x-filament::button color="primary" wire:click="save" type="button">
                Save privileges
            </x-filament::button>
        </div>
    </div>
</x-filament-panels::page>
