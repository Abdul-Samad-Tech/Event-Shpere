<?php

namespace App\Filament\Resources\Users\Tables;

use App\Constants\AppConstant;
use App\Constants\PermissionConstant;
use App\Constants\QrConstant;
use App\Constants\RoleConstant;
use App\Constants\UiConstant;
use App\Models\User;
use App\Services\MailtoService;
use App\Services\QrCodeService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable()
                    ->sortable()
                    ->url(function (User $record, MailtoService $mailtoService): string {
                        return $mailtoService->gmailUrl(
                            $record->email,
                            AppConstant::APP_NAME,
                            'Hello '.$record->name.','
                        );
                    })
                    ->openUrlInNewTab()
                    ->color('primary'),
                TextColumn::make('roles.name')
                    ->label('Roles')
                    ->badge()
                    ->separator(','),
                TextColumn::make('points')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('email_verified_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('roles')
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload(),
            ])
            ->recordActions([
                Action::make('attendanceQr')
                    ->label(UiConstant::LABEL_ATTENDANCE_QR)
                    ->icon('heroicon-o-qr-code')
                    ->color('gray')
                    ->modalHeading(fn (User $record): string => UiConstant::LABEL_ATTENDANCE_QR.' — '.$record->name)
                    ->modalDescription(QrConstant::LABEL_MODAL_HINT)
                    ->modalWidth('lg')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->modalContent(function (User $record, QrCodeService $qrCodeService): View {
                        return view('filament.users.attendance-qr', [
                            'items' => $qrCodeService->cardsForUser($record),
                        ]);
                    }),
                Action::make('privileges')
                    ->label('Privileges')
                    ->icon('heroicon-o-shield-check')
                    ->color('info')
                    ->modalHeading(fn (User $record): string => 'Privileges — '.$record->name)
                    ->modalDescription('Assign roles and optional direct permissions for this user.')
                    ->modalWidth('3xl')
                    ->fillForm(function (User $record): array {
                        foreach (PermissionConstant::ALL as $permissionName) {
                            Permission::findOrCreate($permissionName, 'web');
                        }

                        foreach (RoleConstant::ALL as $roleName) {
                            Role::findOrCreate($roleName, 'web');
                        }

                        return [
                            'roles' => $record->roles->pluck('name')->all(),
                            'permissions' => $record->getDirectPermissions()->pluck('name')->all(),
                        ];
                    })
                    ->schema([
                        Section::make('Roles')
                            ->description('Select one or more roles for this account.')
                            ->schema([
                                CheckboxList::make('roles')
                                    ->label('Roles')
                                    ->options(collect(RoleConstant::ALL)->mapWithKeys(
                                        fn (string $role): array => [$role => ucfirst($role)]
                                    )->all())
                                    ->columns(3)
                                    ->bulkToggleable()
                                    ->required()
                                    ->helperText('Admin can access Filament. Organizer can manage events & scan. Participant is the default student role.'),
                            ]),
                        Section::make('Direct permissions')
                            ->description('Optional user-level permissions beyond role defaults.')
                            ->schema([
                                CheckboxList::make('permissions')
                                    ->label('Permissions')
                                    ->options(PermissionConstant::labels())
                                    ->columns(2)
                                    ->bulkToggleable(),
                            ]),
                    ])
                    ->action(function (User $record, array $data): void {
                        $roles = $data['roles'] ?? [];
                        $permissions = $data['permissions'] ?? [];

                        $record->syncRoles($roles);
                        $record->syncPermissions($permissions);

                        app(PermissionRegistrar::class)->forgetCachedPermissions();

                        Notification::make()
                            ->title('Privileges saved')
                            ->body($record->name.' roles & permissions updated.')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (User $record): bool => (int) $record->id !== (int) auth()->id()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }
}
