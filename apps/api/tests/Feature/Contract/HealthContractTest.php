<?php

namespace Tests\Feature\Contract;

use Illuminate\Support\Facades\Artisan;
use Spectator\Spectator;
use Tests\TestCase;

final class HealthContractTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('l5-swagger:generate');
        Spectator::using('api-docs.json');
    }

    public function test_health_response_matches_openapi_contract(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertValidResponse(200);
    }
}
