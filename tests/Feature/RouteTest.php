<?php

namespace Tests\Feature;

use Tests\TestCase;

class RouteTest extends TestCase
{
    public function test_dashboard_redirects_guests_to_login()
    {
        $dashboard = route('dashboard');

        $this->get($dashboard)->assertRedirect(route('login', ['redirect' => $dashboard]));
    }
}
