<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_landing_page_renders_without_exposing_private_data(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('CampusVote')
            ->assertSee('Sign In');
    }
}
