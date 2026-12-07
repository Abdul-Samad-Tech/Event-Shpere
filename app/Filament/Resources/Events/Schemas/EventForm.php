<?php

namespace App\Filament\Resources\Events\Schemas;

use App\Constants\EventLocationConstant;
use App\Constants\SocietyConstant;
use App\Constants\TeamConstant;
use App\Enums\EventStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (string $operation, ?string $state, callable $set): void {
                        if ($operation === 'create' && filled($state)) {
                            $set('slug', Str::slug($state).'-'.Str::lower(Str::random(6)));
                        }
                    }),
                TextInput::make('slug')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                Textarea::make('description')
                    ->required()
                    ->rows(4)
                    ->columnSpanFull(),
                Select::make('event_category_id')
                    ->label('Category')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('society_id')
                    ->label(SocietyConstant::LABEL_SOCIETY)
                    ->relationship('society', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('organizer_id')
                    ->label('Organizer')
                    ->relationship('organizer', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('venue')
                    ->label(EventLocationConstant::LABEL_VENUE)
                    ->required()
                    ->maxLength(EventLocationConstant::MAX_LENGTH)
                    ->helperText(EventLocationConstant::HINT_VENUE),
                TextInput::make('location')
                    ->label(EventLocationConstant::LABEL_LOCATION)
                    ->required()
                    ->maxLength(EventLocationConstant::MAX_LENGTH)
                    ->helperText(EventLocationConstant::HINT_LOCATION),
                TextInput::make('capacity')
                    ->numeric()
                    ->required()
                    ->minValue(1),
                TextInput::make('team_size_min')
                    ->label(TeamConstant::LABEL_SIZE_MIN)
                    ->numeric()
                    ->minValue(1)
                    ->helperText(TeamConstant::HINT_SIZE),
                TextInput::make('team_size_max')
                    ->label(TeamConstant::LABEL_SIZE_MAX)
                    ->numeric()
                    ->minValue(1)
                    ->rules([
                        fn (Get $get): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                            $min = $get('team_size_min');
                            $max = $value;
                            $minEmpty = $min === null || $min === '';
                            $maxEmpty = $max === null || $max === '';

                            if ($minEmpty xor $maxEmpty) {
                                $fail(TeamConstant::MESSAGE_SIZE_PAIR);
                            }

                            if (! $minEmpty && ! $maxEmpty && (int) $max < (int) $min) {
                                $fail(TeamConstant::MESSAGE_SIZE_RANGE);
                            }
                        },
                    ]),
                DateTimePicker::make('team_deadline_at')
                    ->label(TeamConstant::LABEL_DEADLINE)
                    ->seconds(false)
                    ->helperText(TeamConstant::HINT_DEADLINE),
                Select::make('status')
                    ->options(collect(EventStatus::cases())->mapWithKeys(
                        fn (EventStatus $status): array => [$status->value => Str::headline($status->value)]
                    )->all())
                    ->required()
                    ->native(false),
                DateTimePicker::make('start_at')
                    ->required()
                    ->seconds(false),
                DateTimePicker::make('end_at')
                    ->required()
                    ->seconds(false)
                    ->after('start_at'),
                FileUpload::make('cover_image')
                    ->label('Title / cover image')
                    ->image()
                    ->disk('public')
                    ->directory('covers')
                    ->visibility('public')
                    ->imageResizeMode('contain')
                    ->imagePreviewHeight('220')
                    ->imageEditor()
                    ->helperText('Main banner shown on event cards and the event page. The full image is shown centered, not cropped.'),
                FileUpload::make('gallery_uploads')
                    ->label('Gallery images')
                    ->image()
                    ->multiple()
                    ->reorderable()
                    ->disk('public')
                    ->directory('gallery-uploads')
                    ->visibility('public')
                    ->imageResizeMode('contain')
                    ->imagePreviewHeight('160')
                    ->maxFiles(12)
                    ->helperText('Additional photos for the public event gallery.'),
            ]);
    }
}
