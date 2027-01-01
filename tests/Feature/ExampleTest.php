<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * The home page is only for signed-in users.
     */
    public function test_the_home_page_asks_guests_to_log_in(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }
}
