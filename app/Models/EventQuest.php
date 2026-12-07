<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventQuest extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'event_id',
        'code',
        'title',
        'hint',
        'points',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'points' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return HasMany<QuestCompletion, $this>
     */
    public function completions(): HasMany
    {
        return $this->hasMany(QuestCompletion::class);
    }
}
