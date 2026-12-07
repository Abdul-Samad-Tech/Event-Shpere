<?php

namespace App\Filament\Resources\Events\Pages;

use App\Filament\Resources\Events\EventResource;
use App\Models\Event;
use Filament\Resources\Pages\CreateRecord;

class CreateEvent extends CreateRecord
{
    protected static string $resource = EventResource::class;

    /**
     * @var list<string>
     */
    private array $galleryUploads = [];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $uploads = $data['gallery_uploads'] ?? [];
        unset($data['gallery_uploads']);

        $this->galleryUploads = is_array($uploads)
            ? array_values(array_filter($uploads, static fn ($path): bool => is_string($path) && $path !== ''))
            : [];

        $authId = auth()->id();
        $organizerId = $data['organizer_id'] ?? null;

        $data['created_by'] = is_numeric($authId)
            ? (int) $authId
            : (is_numeric($organizerId) ? (int) $organizerId : null);

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var Event $event */
        $event = $this->record;

        foreach ($this->galleryUploads as $path) {
            $event->addMediaFromDisk($path, 'public')
                ->toMediaCollection('gallery');
        }
    }
}
