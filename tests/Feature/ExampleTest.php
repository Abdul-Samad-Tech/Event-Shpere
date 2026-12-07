<?php

namespace Tests\Feature;

use App\Constants\HomeConstant;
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
            ->assertSee(__(HomeConstant::LABEL_ABOUT_TITLE), false)
            ->assertSee('id="'.HomeConstant::ANCHOR_ABOUT.'"', false);
    }
}
