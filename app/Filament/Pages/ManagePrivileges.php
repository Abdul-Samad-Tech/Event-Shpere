<?php

namespace App\Filament\Pages;

use App\Constants\PermissionConstant;
use App\Constants\RoleConstant;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ManagePrivileges extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $navigationLabel = 'Privileges Matrix';

    protected static ?string $title = 'Privileges Matrix';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.manage-privileges';

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return false;
    }

    /**
     * @var array<string, array<string, bool>>
     */
    public array $matrix = [];

    public function getHeading(): string|Htmlable
    {
        return 'Privileges Matrix';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Toggle permissions per role. Changes apply immediately after save.';
    }

    public function mount(): void
    {
        abort(404);
    }

    public function save(): void
    {
        $this->ensurePermissionsExist();

        foreach (RoleConstant::ALL as $roleName) {
            $role = Role::findOrCreate($roleName, 'web');
            $selected = [];

            foreach (PermissionConstant::ALL as $permissionName) {
                if (($this->matrix[$roleName][$permissionName] ?? false) === true) {
                    $selected[] = $permissionName;
                }
            }

            $role->syncPermissions($selected);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Notification::make()
            ->title('Privileges updated')
            ->body('Role permissions matrix saved successfully.')
            ->success()
            ->send();

        $this->loadMatrix();
    }

    /**
     * @return list<string>
     */
    public function getRolesProperty(): array
    {
        return RoleConstant::ALL;
    }

    /**
     * @return array<string, string>
     */
    public function getPermissionsProperty(): array
    {
        return PermissionConstant::labels();
    }

    private function ensurePermissionsExist(): void
    {
        foreach (PermissionConstant::ALL as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        foreach (RoleConstant::ALL as $roleName) {
            Role::findOrCreate($roleName, 'web');
        }
    }

    private function loadMatrix(): void
    {
        $matrix = [];

        foreach (RoleConstant::ALL as $roleName) {
            $role = Role::findOrCreate($roleName, 'web');
            $rolePermissionNames = $role->permissions->pluck('name')->all();

            foreach (PermissionConstant::ALL as $permissionName) {
                $matrix[$roleName][$permissionName] = in_array($permissionName, $rolePermissionNames, true);
            }
        }

        $this->matrix = $matrix;
    }
}
