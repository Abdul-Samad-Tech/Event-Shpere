<?php

namespace App\Filament\Resources\Certificates\Pages;

use App\Filament\Resources\Certificates\CertificateResource;
use App\Models\EventRegistration;
use App\Services\CertificateService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

class CreateCertificate extends CreateRecord
{
    protected static string $resource = CertificateResource::class;

    protected static ?string $title = 'Generate certificate';

    protected function handleRecordCreation(array $data): Model
    {
        $registration = EventRegistration::query()
            ->with(['user', 'event', 'attendance', 'certificate'])
            ->findOrFail((int) $data['registration_id']);

        $force = (bool) ($data['force_issue'] ?? true);

        try {
            return app(CertificateService::class)->issueForRegistration($registration, $force);
        } catch (RuntimeException $exception) {
            Notification::make()
                ->title('Could not generate certificate')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            $this->halt();
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Certificate generated';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
