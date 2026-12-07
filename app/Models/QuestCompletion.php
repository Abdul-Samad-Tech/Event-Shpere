<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuestCompletion extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'event_quest_id',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<EventQuest, $this>
     */
    public function quest(): BelongsTo
    {
        return $this->belongsTo(EventQuest::class, 'event_quest_id');
    }
}
