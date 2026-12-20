<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \App\Models\Setting::clearRuntimeCache();
    }

    protected function tearDown(): void
    {
        \App\Models\Setting::clearRuntimeCache();
        parent::tearDown();
    }
}
