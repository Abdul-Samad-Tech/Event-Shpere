<?php

namespace App\Filament\Resources\Events\Pages;

use App\Filament\Resources\Events\EventResource;
use App\Models\Event;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditEvent extends EditRecord
{
    protected static string $resource = EventResource::class;

    /**
     * @var list<string>
     */
    private array $galleryUploads = [];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $uploads = $data['gallery_uploads'] ?? [];
        unset($data['gallery_uploads']);

        $this->galleryUploads = is_array($uploads)
            ? array_values(array_filter($uploads, static fn ($path): bool => is_string($path) && $path !== ''))
            : [];

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var Event $event */
        $event = $this->record;

        foreach ($this->galleryUploads as $path) {
            $event->addMediaFromDisk($path, 'public')
                ->toMediaCollection('gallery');
        }
    }
}
