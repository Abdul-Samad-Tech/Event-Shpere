<?php

namespace App\Filament\Resources\Certificates\Tables;

use App\Constants\RouteConstant;
use App\Models\Certificate;
use App\Services\CertificateService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class CertificatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('verification_code')
                    ->searchable()
                    ->copyable()
                    ->sortable(),
                TextColumn::make('registration.user.name')
                    ->label('Participant')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('registration.event.title')
                    ->label('Event')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('file_path')
                    ->label('File')
                    ->placeholder('Not generated')
                    ->toggleable(),
                TextColumn::make('issued_at')
                    ->dateTime()
                    ->placeholder('Pending')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->recordActions([
                ViewAction::make(),
                Action::make('download')
                    ->label('Download')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->url(fn (Certificate $record): string => route(RouteConstant::CERTIFICATES_DOWNLOAD, $record))
                    ->openUrlInNewTab()
                    ->visible(fn (Certificate $record): bool => filled($record->verification_code)),
                Action::make('print')
                    ->label('Print')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->url(fn (Certificate $record): string => route(RouteConstant::CERTIFICATES_PRINT, $record))
                    ->openUrlInNewTab()
                    ->visible(fn (Certificate $record): bool => filled($record->verification_code)),
                Action::make('regenerate')
                    ->label('Regenerate PDF')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (Certificate $record, CertificateService $certificateService): void {
                        $certificateService->regeneratePdf($record);

                        Notification::make()
                            ->title('Certificate regenerated')
                            ->success()
                            ->send();
                    }),
                Action::make('issue')
                    ->label('Issue')
                    ->icon('heroicon-o-document-check')
                    ->color('primary')
                    ->visible(fn (Certificate $record): bool => $record->issued_at === null || blank($record->file_path))
                    ->action(function (Certificate $record, CertificateService $certificateService): void {
                        $record->loadMissing('registration');

                        if ($record->registration === null) {
                            Notification::make()->title('Missing registration')->danger()->send();

                            return;
                        }

                        try {
                            $certificateService->issueForRegistration($record->registration, true);
                            Notification::make()
                                ->title('Certificate generated')
                                ->success()
                                ->send();
                        } catch (\Throwable $exception) {
                            Notification::make()
                                ->title('Generation failed')
                                ->body($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('issue')
                        ->label('Generate certificates')
                        ->icon('heroicon-o-document-check')
                        ->color('success')
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->action(function (Collection $records, CertificateService $certificateService): void {
                            $generated = 0;

                            /** @var Certificate $certificate */
                            foreach ($records as $certificate) {
                                $certificate->loadMissing('registration');

                                if ($certificate->registration === null) {
                                    continue;
                                }

                                try {
                                    $certificateService->issueForRegistration($certificate->registration, true);
                                    $generated++;
                                } catch (\Throwable) {
                                    continue;
                                }
                            }

                            Notification::make()
                                ->title("Generated {$generated} certificate(s)")
                                ->success()
                                ->send();
                        }),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
