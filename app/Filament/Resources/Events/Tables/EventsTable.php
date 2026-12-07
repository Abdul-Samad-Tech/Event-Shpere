<?php

namespace App\Filament\Resources\Events\Tables;

use App\Constants\EventLocationConstant;
use App\Enums\EventStatus;
use App\Models\Event;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class EventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover_image')
                    ->label('Cover')
                    ->disk('public')
                    ->imageHeight(40)
                    ->imageWidth(72)
                    ->extraImgAttributes([
                        'class' => 'rounded object-contain object-center bg-slate-100',
                        'style' => 'object-fit: contain; object-position: center;',
                    ]),
                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category.name')
                    ->label('Category')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('organizer.name')
                    ->label('Organizer')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('venue')
                    ->label(EventLocationConstant::LABEL_VENUE)
                    ->toggleable(),
                TextColumn::make('location')
                    ->label(EventLocationConstant::LABEL_LOCATION)
                    ->toggleable()
                    ->limit(40),
                TextColumn::make('start_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('capacity')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (EventStatus $state): string => Str::headline($state->value))
                    ->color(fn (EventStatus $state): string => match ($state) {
                        EventStatus::Pending => 'warning',
                        EventStatus::Approved => 'success',
                        EventStatus::Rejected => 'danger',
                        EventStatus::Cancelled => 'gray',
                        EventStatus::Completed => 'info',
                    }),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(EventStatus::cases())->mapWithKeys(
                        fn (EventStatus $status): array => [$status->value => Str::headline($status->value)]
                    )->all()),
                SelectFilter::make('event_category_id')
                    ->label('Category')
                    ->relationship('category', 'name'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Event $record): bool => $record->status === EventStatus::Pending)
                    ->action(function (Event $record): void {
                        $record->update(['status' => EventStatus::Approved]);

                        Notification::make()
                            ->title('Event approved')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Event $record): bool => $record->status === EventStatus::Pending)
                    ->action(function (Event $record): void {
                        $record->update(['status' => EventStatus::Rejected]);

                        Notification::make()
                            ->title('Event rejected')
                            ->danger()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('start_at', 'desc');
    }
}
