<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Asset Vite tidak perlu dibangun untuk pengujian HTTP/fitur.
        $this->withoutVite();
    }
}
