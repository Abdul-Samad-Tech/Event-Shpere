<?php

namespace App\Services;

use App\Constants\GalleryConstant;
use App\Constants\PulseConstant;
use App\Constants\RoleConstant;
use App\Enums\GalleryModerationStatus;
use App\Enums\RegistrationStatus;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class GalleryModerationService
{
    public function __construct(
        private readonly EventScheduleService $schedule,
    ) {}

    /**
     * @return Collection<int, Media>
     */
    public function publicMedia(Event $event): Collection
    {
        return $event->getMedia(GalleryConstant::COLLECTION)
            ->filter(fn (Media $media): bool => $this->isPublic($media))
            ->values();
    }

    /**
     * @return Collection<int, Media>
     */
    public function pendingMedia(Event $event): Collection
    {
        return $event->getMedia(GalleryConstant::COLLECTION)
            ->filter(fn (Media $media): bool => $this->statusOf($media) === GalleryModerationStatus::Pending)
            ->values();
    }

    public function canUpload(User $user, Event $event): bool
    {
        if ($this->schedule->status($event) !== PulseConstant::STATUS_ENDED) {
            return false;
        }

        return Attendance::query()
            ->whereNotNull('checked_in_at')
            ->whereHas('registration', function ($query) use ($user, $event): void {
                $query->where('user_id', $user->id)
                    ->where('event_id', $event->id)
                    ->where('status', RegistrationStatus::Registered);
            })
            ->exists();
    }

    public function canModerate(User $user, Event $event): bool
    {
        return (int) $event->organizer_id === (int) $user->id
            || $user->hasRole(RoleConstant::ROLE_ADMIN);
    }

    public function upload(User $user, Event $event, TemporaryUploadedFile $file): Media
    {
        if (! $this->canUpload($user, $event)) {
            throw new InvalidArgumentException(GalleryConstant::LABEL_REGISTERED_ONLY);
        }

        $pendingCount = $this->pendingMedia($event)
            ->filter(fn (Media $media): bool => (int) $media->getCustomProperty(GalleryConstant::PROPERTY_UPLOADER) === (int) $user->id)
            ->count();

        if ($pendingCount >= GalleryConstant::MAX_UPLOADS) {
            throw new InvalidArgumentException(GalleryConstant::MESSAGE_MAX_PENDING);
        }

        return $event->addMedia($file->getRealPath())
            ->usingFileName($file->getClientOriginalName())
            ->withCustomProperties([
                GalleryConstant::PROPERTY_STATUS => GalleryModerationStatus::Pending->value,
                GalleryConstant::PROPERTY_UPLOADER => $user->id,
            ])
            ->toMediaCollection(GalleryConstant::COLLECTION);
    }

    public function approve(User $actor, Event $event, int $mediaId): void
    {
        $media = $this->ownedPending($actor, $event, $mediaId);
        $media->setCustomProperty(GalleryConstant::PROPERTY_STATUS, GalleryModerationStatus::Approved->value);
        $media->save();
    }

    public function reject(User $actor, Event $event, int $mediaId): void
    {
        $media = $this->ownedPending($actor, $event, $mediaId);
        $media->setCustomProperty(GalleryConstant::PROPERTY_STATUS, GalleryModerationStatus::Rejected->value);
        $media->save();
    }

    public function isPublic(Media $media): bool
    {
        $status = $this->statusOf($media);

        return $status === null || $status === GalleryModerationStatus::Approved;
    }

    public function statusOf(Media $media): ?GalleryModerationStatus
    {
        $raw = $media->getCustomProperty(GalleryConstant::PROPERTY_STATUS);

        if (! is_string($raw) || $raw === '') {
            return null;
        }

        return GalleryModerationStatus::tryFrom($raw);
    }

    private function ownedPending(User $actor, Event $event, int $mediaId): Media
    {
        if (! $this->canModerate($actor, $event)) {
            abort(403);
        }

        $media = $event->getMedia(GalleryConstant::COLLECTION)->firstWhere('id', $mediaId);

        if ($media === null || $this->statusOf($media) !== GalleryModerationStatus::Pending) {
            throw new InvalidArgumentException(GalleryConstant::MESSAGE_NOT_PENDING);
        }

        return $media;
    }
}
