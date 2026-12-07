<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_landing_page_renders_with_webp_logo_and_favicon(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('CampusVote')
            ->assertSee('Sign In')
            ->assertSee('images/campusvote-logo.webp')
            ->assertSee('images/campusvote-mascot.webp');

        $this->assertFileExists(public_path('images/campusvote-logo.webp'));
        $this->assertFileExists(public_path('images/campusvote-mascot.webp'));
        $this->assertFileDoesNotExist(public_path('CampusVote friendly ballot box mascot-1.png'));
    }
}
