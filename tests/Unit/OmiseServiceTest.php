<?php

namespace Tests\Unit;

use App\Services\OmiseService;
use Tests\TestCase;

class OmiseServiceTest extends TestCase
{
    public function test_it_can_be_resolved_without_omise_keys()
    {
        config(['services.omise.secret_key' => null, 'services.omise.public_key' => null]);

        $this->assertInstanceOf(OmiseService::class, app(OmiseService::class));
    }
}
