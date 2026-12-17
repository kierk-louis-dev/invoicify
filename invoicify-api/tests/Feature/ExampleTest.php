<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_unknown_api_routes_are_not_served_the_react_app(): void
    {
        $this->getJson('/api/does-not-exist')->assertStatus(404);
    }
}