<?php

namespace App\Filament\Resources\ContactMessages;

use App\Constants\ContactConstant;
use App\Enums\ContactStatus;
use App\Enums\ContactTopic;
use App\Filament\Resources\ContactMessages\Pages\ManageContactMessages;
use App\Models\ContactMessage;
use App\Services\ContactService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Contact inbox';

    protected static ?int $navigationSort = 7;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = ContactMessage::query()
            ->where('status', ContactStatus::New)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->disabled(),
            TextInput::make('email')
                ->disabled(),
            Select::make('topic')
                ->options(ContactConstant::topicLabels())
                ->disabled(),
            Select::make('status')
                ->options(ContactConstant::statusLabels())
                ->required(),
            Textarea::make('message')
                ->rows(8)
                ->disabled()
                ->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Message')
                ->columns(2)
                ->schema([
                    TextEntry::make('name'),
                    TextEntry::make('email')
                        ->copyable(),
                    TextEntry::make('topic')
                        ->formatStateUsing(fn (ContactTopic|string $state): string => self::formatTopicLabel($state)),
                    TextEntry::make('status')
                        ->badge()
                        ->formatStateUsing(fn (ContactStatus|string $state): string => self::formatStatusLabel($state)),
                    TextEntry::make('user.name')
                        ->label('Signed-in user')
                        ->placeholder('Guest'),
                    TextEntry::make('created_at')
                        ->dateTime(),
                    TextEntry::make('message')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->searchable(),
                TextColumn::make('topic')
                    ->formatStateUsing(fn (ContactTopic|string $state): string => self::formatTopicLabel($state))
                    ->badge(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (ContactStatus $state): string => match ($state) {
                        ContactStatus::New => 'warning',
                        ContactStatus::Read => 'info',
                        ContactStatus::Replied => 'success',
                        ContactStatus::Archived => 'gray',
                    })
                    ->formatStateUsing(fn (ContactStatus|string $state): string => self::formatStatusLabel($state)),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(ContactConstant::statusLabels()),
                SelectFilter::make('topic')
                    ->options(ContactConstant::topicLabels()),
            ])
            ->recordActions([
                ViewAction::make()
                    ->before(function (ContactMessage $record, ContactService $contactService): void {
                        $contactService->markRead($record);
                    }),
                Action::make('markReplied')
                    ->label('Mark replied')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (ContactMessage $record): bool => $record->status !== ContactStatus::Replied)
                    ->action(function (ContactMessage $record, ContactService $contactService): void {
                        $contactService->markStatus($record, ContactStatus::Replied);
                        Notification::make()->title('Marked as replied')->success()->send();
                    }),
                Action::make('archive')
                    ->label('Archive')
                    ->icon('heroicon-o-archive-box')
                    ->color('gray')
                    ->visible(fn (ContactMessage $record): bool => $record->status !== ContactStatus::Archived)
                    ->action(function (ContactMessage $record, ContactService $contactService): void {
                        $contactService->markStatus($record, ContactStatus::Archived);
                        Notification::make()->title('Archived')->success()->send();
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageContactMessages::route('/'),
        ];
    }

    public static function formatTopicLabel(ContactTopic|string $state): string
    {
        $value = $state instanceof ContactTopic ? $state->value : $state;
        $labels = ContactConstant::topicLabels();

        return $labels[$value] ?? $value;
    }

    public static function formatStatusLabel(ContactStatus|string $state): string
    {
        $value = $state instanceof ContactStatus ? $state->value : $state;
        $labels = ContactConstant::statusLabels();

        return $labels[$value] ?? $value;
    }
}
