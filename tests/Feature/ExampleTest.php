<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee(__(\App\Constants\HomeConstant::LABEL_ABOUT_TITLE), false)
            ->assertSee('id="'.\App\Constants\HomeConstant::ANCHOR_ABOUT.'"', false);
    }
}
