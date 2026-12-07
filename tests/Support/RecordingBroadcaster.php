<?php

namespace Tests\Support;

use Illuminate\Broadcasting\Broadcasters\Broadcaster;

class RecordingBroadcaster extends Broadcaster
{
    /**
     * @var list<array{channels: list<string>, event: string, payload: array<string, mixed>}>
     */
    public array $broadcasts = [];

    public function auth($request)
    {
        return null;
    }

    public function validAuthenticationResponse($request, $result)
    {
        return $result;
    }

    public function broadcast(array $channels, $event, array $payload = []): void
    {
        $this->broadcasts[] = [
            'channels' => array_map(fn (mixed $channel): string => (string) $channel, $channels),
            'event' => (string) $event,
            'payload' => $payload,
        ];
    }
}
