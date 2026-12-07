<?php

namespace App\Services;

use App\Constants\CommandPaletteConstant;
use App\Constants\GestureConstant;
use App\Constants\HomeConstant;
use App\Constants\RoleConstant;
use App\Constants\RouteConstant;
use App\Constants\UiConstant;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;
use App\Types\CommandItem;

class CommandPaletteService
{
    /**
     * @return list<CommandItem>
     */
    public function search(string $query, ?User $user): array
    {
        $query = $this->plain($query);
        $items = [];

        foreach ($this->actions($user) as $item) {
            if ($this->matches($item, $query)) {
                $items[] = $item;
            }
        }

        foreach ($this->pages($user) as $item) {
            if ($this->matches($item, $query)) {
                $items[] = $item;
            }
        }

        if ($query !== '') {
            array_push($items, ...$this->events($query));
        }

        return array_slice($items, 0, CommandPaletteConstant::RESULT_LIMIT);
    }

    /**
     * @return list<CommandItem>
     */
    private function actions(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $items = [
            new CommandItem(
                CommandPaletteConstant::KIND_ACTION,
                CommandPaletteConstant::LABEL_MY_TICKETS,
                UiConstant::LABEL_DASHBOARD,
                route(RouteConstant::DASHBOARD_PARTICIPANT),
            ),
        ];

        if ($user->hasRole(RoleConstant::ROLE_ORGANIZER) || $user->hasRole(RoleConstant::ROLE_ADMIN)) {
            array_unshift($items, new CommandItem(
                CommandPaletteConstant::KIND_ACTION,
                CommandPaletteConstant::LABEL_CREATE_EVENT,
                UiConstant::LABEL_CREATE_EVENT,
                route(RouteConstant::EVENTS_CREATE),
            ));
        }

        return $items;
    }

    /**
     * @return list<CommandItem>
     */
    private function pages(?User $user): array
    {
        $items = [
            $this->page(GestureConstant::LABEL_HOME, route(RouteConstant::HOME)),
            $this->page(UiConstant::LABEL_EVENTS, route(RouteConstant::EVENTS_INDEX)),
            $this->page(UiConstant::LABEL_LEADERBOARD, route(RouteConstant::LEADERBOARD)),
            $this->page(UiConstant::LABEL_VERIFY_CERTIFICATE, route(RouteConstant::CERTIFICATES_VERIFY)),
            $this->page(UiConstant::LABEL_CONTACT, route(RouteConstant::CONTACT)),
        ];

        if ($user === null) {
            $items[] = $this->page(HomeConstant::LABEL_SIGN_IN, route(RouteConstant::LOGIN));
            $items[] = $this->page(CommandPaletteConstant::LABEL_REGISTER, route(RouteConstant::REGISTER));

            return $items;
        }

        $items[] = $this->page(UiConstant::LABEL_DASHBOARD, route(RouteConstant::DASHBOARD));
        $items[] = $this->page(UiConstant::LABEL_PROFILE, route(RouteConstant::PROFILE));

        return $items;
    }

    /**
     * @return list<CommandItem>
     */
    private function events(string $query): array
    {
        $term = '%'.addcslashes($query, '%_\\').'%';

        return Event::query()
            ->where('status', EventStatus::Approved)
            ->where(function ($builder) use ($term): void {
                $builder->where('title', 'like', $term)
                    ->orWhere('venue', 'like', $term);
            })
            ->orderBy('title')
            ->limit(CommandPaletteConstant::EVENT_LIMIT)
            ->get(['title', 'slug', 'venue'])
            ->map(fn (Event $event): CommandItem => new CommandItem(
                CommandPaletteConstant::KIND_EVENT,
                $event->title,
                (string) $event->venue,
                route(RouteConstant::EVENTS_SHOW, $event),
            ))
            ->all();
    }

    private function page(string $label, string $url): CommandItem
    {
        return new CommandItem(CommandPaletteConstant::KIND_PAGE, $label, '', $url);
    }

    private function matches(CommandItem $item, string $query): bool
    {
        if ($query === '') {
            return true;
        }

        return mb_stripos($item->label, $query) !== false
            || ($item->hint !== '' && mb_stripos($item->hint, $query) !== false);
    }

    private function plain(string $query): string
    {
        $clean = trim((string) preg_replace('/\s+/', ' ', strip_tags($query)));

        return mb_substr($clean, 0, CommandPaletteConstant::QUERY_LIMIT);
    }
}
