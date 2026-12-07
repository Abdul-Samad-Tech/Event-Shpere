<?php

namespace App\Services;

use App\Constants\GamificationConstant;
use App\Constants\QuestConstant;
use App\Enums\QuestType;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventQuest;
use App\Models\EventRegistration;
use App\Models\QuestCompletion;
use App\Models\User;
use App\Types\EventQuestCard;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class QuestService
{
    public function __construct(
        private readonly GamificationService $gamificationService,
    ) {
    }

    public function seedForEvent(Event $event): void
    {
        if (EventQuest::query()->where('event_id', $event->id)->exists()) {
            return;
        }

        foreach ($this->blueprint() as $row) {
            EventQuest::query()->create([
                'event_id' => $event->id,
                'code' => $row['code'],
                'title' => $row['title'],
                'hint' => $row['hint'],
                'points' => $row['points'],
            ]);
        }
    }

    /**
     * @return Collection<int, array{event: Event, cards: list<EventQuestCard>}>
     */
    public function boardFor(User $user, int $limit = 3): Collection
    {
        $eventIds = EventRegistration::query()
            ->where('user_id', $user->id)
            ->where('status', RegistrationStatus::Registered)
            ->pluck('event_id');

        $events = Event::query()
            ->whereIn('id', $eventIds)
            ->where('end_at', '>=', Carbon::now('UTC'))
            ->orderBy('start_at')
            ->limit($limit)
            ->get();

        return $events->map(fn (Event $event): array => [
            'event' => $event,
            'cards' => $this->cardsFor($user, $event),
        ])->values();
    }

    /**
     * @return list<EventQuestCard>
     */
    public function cardsFor(User $user, Event $event): array
    {
        $this->seedForEvent($event);

        $quests = EventQuest::query()
            ->where('event_id', $event->id)
            ->orderBy('id')
            ->get();

        $completedIds = QuestCompletion::query()
            ->where('user_id', $user->id)
            ->whereIn('event_quest_id', $quests->modelKeys())
            ->pluck('event_quest_id')
            ->all();

        $cards = [];

        foreach ($quests as $quest) {
            $cards[] = new EventQuestCard(
                id: (int) $quest->id,
                code: $quest->code,
                title: $quest->title,
                hint: $quest->hint,
                points: (int) $quest->points,
                completed: in_array((int) $quest->id, $completedIds, true),
            );
        }

        return $cards;
    }

    public function complete(User $user, Event $event, QuestType $type): bool
    {
        $this->seedForEvent($event);

        $quest = EventQuest::query()
            ->where('event_id', $event->id)
            ->where('code', $type->value)
            ->first();

        if ($quest === null) {
            return false;
        }

        $alreadyDone = QuestCompletion::query()
            ->where('user_id', $user->id)
            ->where('event_quest_id', $quest->id)
            ->exists();

        if ($alreadyDone) {
            return false;
        }

        DB::transaction(function () use ($user, $quest): void {
            QuestCompletion::query()->create([
                'user_id' => $user->id,
                'event_quest_id' => $quest->id,
                'completed_at' => Carbon::now('UTC'),
            ]);

            $this->gamificationService->awardPoints($user, (int) $quest->points, 'quest:'.$quest->code);
        });

        return true;
    }

    /**
     * @return list<array{code: string, title: string, hint: string, points: int}>
     */
    private function blueprint(): array
    {
        return [
            [
                'code' => QuestConstant::CODE_CLAIM_SEAT,
                'title' => QuestConstant::TITLE_CLAIM_SEAT,
                'hint' => QuestConstant::HINT_CLAIM_SEAT,
                'points' => GamificationConstant::POINTS_QUEST_CLAIM_SEAT,
            ],
            [
                'code' => QuestConstant::CODE_TAP_GO,
                'title' => QuestConstant::TITLE_TAP_GO,
                'hint' => QuestConstant::HINT_TAP_GO,
                'points' => GamificationConstant::POINTS_QUEST_TAP_GO,
            ],
            [
                'code' => QuestConstant::CODE_EXPLORE_MAP,
                'title' => QuestConstant::TITLE_EXPLORE_MAP,
                'hint' => QuestConstant::HINT_EXPLORE_MAP,
                'points' => GamificationConstant::POINTS_QUEST_EXPLORE_MAP,
            ],
            [
                'code' => QuestConstant::CODE_RAPID_FEEDBACK,
                'title' => QuestConstant::TITLE_RAPID_FEEDBACK,
                'hint' => QuestConstant::HINT_RAPID_FEEDBACK,
                'points' => GamificationConstant::POINTS_QUEST_RAPID_FEEDBACK,
            ],
        ];
    }
}
