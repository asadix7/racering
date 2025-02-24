<?php

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

class RouteTest extends TestCase
{
    /**
     * A basic feature test example.
     *
     * @return void
     */
    public function test_dashboard_route()
    {
        $response = $this->get('/dashboard');

        $response->assertStatus(200);
        $response->assertViewIs('dashboard.home'); // Assuming the dashboard home view name is 'dashboard.home'
    }

    // Add more tests for other routes here
}
