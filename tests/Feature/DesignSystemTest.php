<?php

namespace Tests\Feature;

use App\Constants\DesignSystemConstant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesignSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_catalog_route_is_closed_outside_local(): void
    {
        $this->get('/design-system')->assertNotFound();
    }

    public function test_the_catalog_view_renders_the_shared_pieces(): void
    {
        $this->view('design-system')
            ->assertSee(DesignSystemConstant::LABEL_TITLE)
            ->assertSee(DesignSystemConstant::PRESET_SUBTLE)
            ->assertSee(DesignSystemConstant::PRESET_STANDARD)
            ->assertSee(DesignSystemConstant::PRESET_EXPRESSIVE)
            ->assertSee(DesignSystemConstant::EMPTY_TITLE)
            ->assertSee(DesignSystemConstant::TOAST_TITLE)
            ->assertSee(DesignSystemConstant::LABEL_SURFACES)
            ->assertSee(DesignSystemConstant::LABEL_SURFACE_GLASS)
            ->assertSee(DesignSystemConstant::LABEL_GLASS_NOISE)
            ->assertSee(DesignSystemConstant::LABEL_PRESS)
            ->assertSee(DesignSystemConstant::LABEL_GLASS_NOTE);
    }
}
