<?php

namespace App\Filament\Resources\Certificates\Schemas;

use App\Enums\RegistrationStatus;
use App\Models\EventRegistration;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CertificateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('registration_id')
                    ->label('Participant registration')
                    ->options(
                        fn (): array => EventRegistration::query()
                            ->with(['user', 'event'])
                            ->where('status', RegistrationStatus::Registered)
                            ->whereDoesntHave('certificate')
                            ->latest('registered_at')
                            ->limit(200)
                            ->get()
                            ->mapWithKeys(
                                fn (EventRegistration $registration): array => [
                                    $registration->id => ($registration->user?->name ?? 'User')
                                        .' — '
                                        .($registration->event?->title ?? 'Event'),
                                ]
                            )
                            ->all()
                    )
                    ->searchable()
                    ->required()
                    ->helperText('Only registered participants without an existing certificate are listed.'),
                Toggle::make('force_issue')
                    ->label('Generate even without check-in')
                    ->helperText('Admin override: issue certificate before QR attendance if needed.')
                    ->default(true),
            ]);
    }
}
