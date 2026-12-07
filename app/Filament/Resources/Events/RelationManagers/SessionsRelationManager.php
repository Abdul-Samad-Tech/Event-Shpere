<?php

namespace App\Filament\Resources\Events\RelationManagers;

use App\Constants\SessionConstant;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SessionsRelationManager extends RelationManager
{
    protected static string $relationship = 'sessions';

    protected static ?string $title = 'Sessions';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label(SessionConstant::LABEL_TITLE)
                    ->searchable(),
                TextColumn::make('speaker_name')
                    ->label(SessionConstant::LABEL_SPEAKER),
                TextColumn::make('track')
                    ->label(SessionConstant::LABEL_TRACK),
                TextColumn::make('room')
                    ->label(SessionConstant::LABEL_ROOM),
                TextColumn::make('starts_at')
                    ->label(SessionConstant::LABEL_STARTS)
                    ->dateTime(),
                TextColumn::make('ends_at')
                    ->label(SessionConstant::LABEL_ENDS)
                    ->dateTime(),
                TextColumn::make('capacity')
                    ->label(SessionConstant::LABEL_CAPACITY),
            ])
            ->headerActions([
                CreateAction::make()
                    ->schema($this->fields()),
            ])
            ->recordActions([
                EditAction::make()
                    ->schema($this->fields()),
                DeleteAction::make(),
            ])
            ->defaultSort('starts_at');
    }

    /**
     * @return list<TextInput|Textarea|DateTimePicker>
     */
    private function fields(): array
    {
        return [
            TextInput::make('title')
                ->label(SessionConstant::LABEL_TITLE)
                ->required()
                ->maxLength(SessionConstant::TITLE_MAX),
            TextInput::make('speaker_name')
                ->label(SessionConstant::LABEL_SPEAKER)
                ->maxLength(SessionConstant::SPEAKER_MAX),
            Textarea::make('speaker_bio')
                ->label(SessionConstant::LABEL_BIO)
                ->rows(3)
                ->maxLength(SessionConstant::BIO_MAX),
            TextInput::make('track')
                ->label(SessionConstant::LABEL_TRACK)
                ->maxLength(SessionConstant::TRACK_MAX),
            TextInput::make('room')
                ->label(SessionConstant::LABEL_ROOM)
                ->maxLength(SessionConstant::ROOM_MAX),
            DateTimePicker::make('starts_at')
                ->label(SessionConstant::LABEL_STARTS)
                ->required()
                ->seconds(false),
            DateTimePicker::make('ends_at')
                ->label(SessionConstant::LABEL_ENDS)
                ->required()
                ->seconds(false)
                ->after('starts_at'),
            TextInput::make('capacity')
                ->label(SessionConstant::LABEL_CAPACITY)
                ->numeric()
                ->minValue(1),
        ];
    }
}
