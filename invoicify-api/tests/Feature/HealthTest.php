<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_reports_ok_when_database_is_reachable(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'db' => 'ok']);
    }

    public function test_version_endpoint_is_public(): void
    {
        $this->getJson('/api/version')
            ->assertOk()
            ->assertJsonStructure(['commit']);
    }
}