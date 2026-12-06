<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_endpoint_returns_ok_with_jakarta_timezone(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('app', 'Rutinku')
            ->assertJsonPath('timezone', 'Asia/Jakarta')
            ->assertJsonStructure(['status', 'app', 'timezone', 'time']);
    }
}