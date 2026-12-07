<?php

namespace App\Filament\Resources\Certificates\Pages;

use App\Filament\Resources\Certificates\CertificateResource;
use App\Models\Certificate;
use App\Services\CertificateService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewCertificate extends ViewRecord
{
    protected static string $resource = CertificateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download')
                ->label('Download PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->url(fn (Certificate $record): string => route('certificates.download', $record))
                ->openUrlInNewTab(),
            Action::make('print')
                ->label('Print')
                ->icon('heroicon-o-printer')
                ->color('info')
                ->url(fn (Certificate $record): string => route('certificates.print', $record))
                ->openUrlInNewTab(),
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
            DeleteAction::make(),
        ];
    }
}
