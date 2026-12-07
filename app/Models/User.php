<?php

namespace App\Models;

use App\Constants\RoleConstant;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use LogsActivity;
    use Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'points',
        'avatar_path',
        'google_id',
        'onboarded_at',
        'interest_category_ids',
        'preferred_bucket',
        'locale',
        'show_attendance',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'points' => 'integer',
            'onboarded_at' => 'datetime',
            'interest_category_ids' => 'array',
            'show_attendance' => 'boolean',
        ];
    }

    public function avatarUrl(): ?string
    {
        if (blank($this->avatar_path)) {
            return null;
        }

        if (str_starts_with($this->avatar_path, 'http://') || str_starts_with($this->avatar_path, 'https://')) {
            return $this->avatar_path;
        }

        return Storage::disk('public')->url($this->avatar_path);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/u', trim($this->name)) ?: [];
        $letters = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            if (is_string($part) && $part !== '') {
                $letters .= mb_substr($part, 0, 1);
            }
        }

        return mb_strtoupper($letters);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasRole(RoleConstant::ROLE_ADMIN);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'points', 'avatar_path'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * @return HasMany<Event, $this>
     */
    public function organizedEvents(): HasMany
    {
        return $this->hasMany(Event::class, 'organizer_id');
    }

    /**
     * @return HasMany<Society, $this>
     */
    public function ownedSocieties(): HasMany
    {
        return $this->hasMany(Society::class, 'owner_id');
    }

    /**
     * @return BelongsToMany<Society, $this>
     */
    public function followedSocieties(): BelongsToMany
    {
        return $this->belongsToMany(Society::class, 'society_followers')->withTimestamps();
    }

    /**
     * @return HasMany<EventRegistration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    /**
     * @return HasMany<EventTeamMember, $this>
     */
    public function teamMemberships(): HasMany
    {
        return $this->hasMany(EventTeamMember::class);
    }

    /**
     * @return BelongsToMany<EventSession, $this>
     */
    public function sessionPicks(): BelongsToMany
    {
        return $this->belongsToMany(EventSession::class, 'user_session_picks')->withTimestamps();
    }

    /**
     * @return HasMany<EventBookmark, $this>
     */
    public function bookmarks(): HasMany
    {
        return $this->hasMany(EventBookmark::class);
    }

    /**
     * @return BelongsToMany<Event, $this>
     */
    public function bookmarkedEvents(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_bookmarks')->withTimestamps();
    }

    /**
     * @return HasMany<UserBadge, $this>
     */
    public function badges(): HasMany
    {
        return $this->hasMany(UserBadge::class);
    }

    /**
     * @return HasMany<QuestCompletion, $this>
     */
    public function questCompletions(): HasMany
    {
        return $this->hasMany(QuestCompletion::class);
    }

    /**
     * @return HasMany<ContactMessage, $this>
     */
    public function contactMessages(): HasMany
    {
        return $this->hasMany(ContactMessage::class);
    }
}
