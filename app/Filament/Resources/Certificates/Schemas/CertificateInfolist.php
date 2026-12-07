<?php

namespace App\Filament\Resources\Certificates\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CertificateInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Certificate details')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('verification_code')
                            ->label('Verification code')
                            ->copyable()
                            ->columnSpanFull(),
                        TextEntry::make('registration.user.name')
                            ->label('Participant'),
                        TextEntry::make('registration.event.title')
                            ->label('Event'),
                        TextEntry::make('issued_at')
                            ->dateTime()
                            ->placeholder('Pending'),
                        TextEntry::make('file_path')
                            ->label('PDF path')
                            ->placeholder('Not generated'),
                        TextEntry::make('created_at')
                            ->dateTime(),
                        TextEntry::make('updated_at')
                            ->dateTime(),
                    ]),
            ]);
    }
}
