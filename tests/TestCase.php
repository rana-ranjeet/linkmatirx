<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.seo.ahrefs.api_key' => null,
            'services.seo.moz.api_token' => null,
            'services.seo.moz.access_id' => null,
            'services.seo.moz.secret_key' => null,
        ]);
    }
}
