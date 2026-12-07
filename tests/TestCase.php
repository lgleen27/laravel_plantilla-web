<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $defaultConnection = config('database.default');
        $database = config("database.connections.{$defaultConnection}.database");

        if ($defaultConnection !== 'sqlite' || $database !== ':memory:') {
            throw new \RuntimeException(
                "Aborting test run: expected sqlite :memory:, got [{$defaultConnection}:{$database}]. Clear cached config or check phpunit.xml."
            );
        }
    }
}
