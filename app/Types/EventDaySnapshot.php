<?php

namespace App\Types;

readonly class EventDaySnapshot
{
    public function __construct(
        public int $registrationId,
        public int $eventId,
        public string $eventTitle,
        public string $eventSlug,
        public string $status,
        public int $startsInSeconds,
        public ?string $nowTitle,
        public ?string $nextTitle,
        public ?string $announcement,
        public ?string $roomLabel,
        public ?string $highlightZone,
        public string $suggestedGateId,
        public string $suggestedGateLabel,
        public string $suggestedQueueLabel,
        public string $offlineUrl,
        public string $scheduleUrl,
        public string $scheduleIcsUrl,
    ) {}

    /**
     * @return array{
     *     registrationId: int,
     *     eventId: int,
     *     eventTitle: string,
     *     eventSlug: string,
     *     status: string,
     *     startsInSeconds: int,
     *     nowTitle: ?string,
     *     nextTitle: ?string,
     *     announcement: ?string,
     *     roomLabel: ?string,
     *     highlightZone: ?string,
     *     suggestedGateId: string,
     *     suggestedGateLabel: string,
     *     suggestedQueueLabel: string,
     *     offlineUrl: string,
     *     scheduleUrl: string,
     *     scheduleIcsUrl: string
     * }
     */
    public function toArray(): array
    {
        return [
            'registrationId' => $this->registrationId,
            'eventId' => $this->eventId,
            'eventTitle' => $this->eventTitle,
            'eventSlug' => $this->eventSlug,
            'status' => $this->status,
            'startsInSeconds' => $this->startsInSeconds,
            'nowTitle' => $this->nowTitle,
            'nextTitle' => $this->nextTitle,
            'announcement' => $this->announcement,
            'roomLabel' => $this->roomLabel,
            'highlightZone' => $this->highlightZone,
            'suggestedGateId' => $this->suggestedGateId,
            'suggestedGateLabel' => $this->suggestedGateLabel,
            'suggestedQueueLabel' => $this->suggestedQueueLabel,
            'offlineUrl' => $this->offlineUrl,
            'scheduleUrl' => $this->scheduleUrl,
            'scheduleIcsUrl' => $this->scheduleIcsUrl,
        ];
    }
}
