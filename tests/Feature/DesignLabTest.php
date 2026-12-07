<?php

namespace Tests\Feature;

use App\Constants\DesignLabConstant;
use Tests\TestCase;

class DesignLabTest extends TestCase
{
    public function test_the_lab_route_is_closed_outside_local(): void
    {
        $this->get('/design-lab')->assertNotFound();
    }

    public function test_the_lab_view_renders_the_three_variants(): void
    {
        $this->view('design-lab')
            ->assertSee(DesignLabConstant::LABEL_TITLE)
            ->assertSee(DesignLabConstant::LABEL_QUIET)
            ->assertSee(DesignLabConstant::LABEL_GLASS)
            ->assertSee(DesignLabConstant::LABEL_TACTILE)
            ->assertSee(DesignLabConstant::EVENTS[0]['title'])
            ->assertSee(DesignLabConstant::SAMPLE_NAME)
            ->assertSee(DesignLabConstant::LABEL_ADMIT);
    }
}
