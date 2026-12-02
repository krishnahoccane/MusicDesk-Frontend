<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Most tests activate domains directly; the "add the domain first" rule is covered by its own test.
        if (Schema::hasTable('settings')) {
            app(\App\Support\Settings::class)->set(['general.require_registered_domains' => false]);
        }
    }
}
