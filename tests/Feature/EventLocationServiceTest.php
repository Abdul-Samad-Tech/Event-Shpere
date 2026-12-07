<?php

namespace Tests\Feature;

use App\Services\EventLocationService;
use Tests\TestCase;

class EventLocationServiceTest extends TestCase
{
    public function test_combines_venue_and_distinct_location(): void
    {
        $service = new EventLocationService;
        $links = $service->linksFor('Main Auditorium', 'FAST-NUCES, Faisal Town, Lahore');

        $this->assertNotNull($links);
        $this->assertSame('Main Auditorium, FAST-NUCES, Faisal Town, Lahore', $links->query);
        $this->assertStringContainsString('google.com/maps/search', $links->mapsUrl);
        $this->assertStringContainsString('output=embed', $links->embedUrl);
        $this->assertStringContainsString('destination=', $links->directionsUrl);
    }

    public function test_omits_venue_when_already_in_location(): void
    {
        $service = new EventLocationService;
        $query = $service->mapsQuery('Auditorium', 'Main Auditorium, Campus Road');

        $this->assertSame('Main Auditorium, Campus Road', $query);
    }

    public function test_returns_null_when_both_fields_are_empty(): void
    {
        $service = new EventLocationService;

        $this->assertNull($service->linksFor('  ', ''));
    }
}
