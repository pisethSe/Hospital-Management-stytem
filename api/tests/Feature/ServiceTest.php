<?php

namespace Tests\Feature;

use Tests\TestCase;

class ServiceTest extends TestCase
{
    public function test_service_identifies_itself_without_returning_hospital_records(): void
    {
        $this->getJson('/')->assertOk()->assertExactJson(['service' => 'HMS']);
    }
}
