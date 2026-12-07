<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Services\ResponsiveImageService;
use Carbon\CarbonInterface;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Event extends Model implements HasMedia
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    use InteractsWithMedia;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'slug',
        'description',
        'event_category_id',
        'society_id',
        'venue',
        'location',
        'start_at',
        'end_at',
        'capacity',
        'team_size_min',
        'team_size_max',
        'team_deadline_at',
        'status',
        'organizer_id',
        'cover_image',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'capacity' => 'integer',
            'team_size_min' => 'integer',
            'team_size_max' => 'integer',
            'team_deadline_at' => 'datetime',
            'status' => EventStatus::class,
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function isTeamEvent(): bool
    {
        return $this->team_size_max !== null;
    }

    public function teamDeadline(): CarbonInterface
    {
        return $this->team_deadline_at ?? $this->start_at;
    }

    /**
     * @return BelongsTo<EventCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(EventCategory::class, 'event_category_id');
    }

    /**
     * @return BelongsTo<Society, $this>
     */
    public function society(): BelongsTo
    {
        return $this->belongsTo(Society::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<EventRegistration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    /**
     * @return HasMany<EventBookmark, $this>
     */
    public function bookmarks(): HasMany
    {
        return $this->hasMany(EventBookmark::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function bookmarkers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'event_bookmarks')->withTimestamps();
    }

    /**
     * @return HasMany<EventSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(EventSession::class)->orderBy('starts_at')->orderBy('id');
    }

    /**
     * @return HasMany<EventTeam, $this>
     */
    public function teams(): HasMany
    {
        return $this->hasMany(EventTeam::class);
    }

    /**
     * @return HasMany<EventAnnouncement, $this>
     */
    public function announcements(): HasMany
    {
        return $this->hasMany(EventAnnouncement::class);
    }

    /**
     * @return HasMany<Feedback, $this>
     */
    public function feedback(): HasMany
    {
        return $this->hasMany(Feedback::class);
    }

    /**
     * @return HasMany<EventQuest, $this>
     */
    public function quests(): HasMany
    {
        return $this->hasMany(EventQuest::class);
    }

    public function coverImageUrl(): ?string
    {
        if (filled($this->cover_image) && Storage::disk('public')->exists($this->cover_image)) {
            return Storage::disk('public')->url($this->cover_image);
        }

        $coverMedia = $this->getFirstMedia('cover');

        if ($coverMedia !== null) {
            return $coverMedia->getUrl();
        }

        if (filled($this->cover_image)) {
            return asset('storage/'.$this->cover_image);
        }

        return null;
    }

    public function coverImageSrcset(): ?string
    {
        return app(ResponsiveImageService::class)->coverSrcset($this);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gallery')
            ->useDisk('public');

        $this->addMediaCollection('cover')
            ->singleFile()
            ->useDisk('public');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->fit(Fit::Contain, 800, 450)
            ->nonQueued();
    }
}
