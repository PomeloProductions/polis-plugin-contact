<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Tests;

use Orchestra\Testbench\TestCase as OrchestraTestCase;
use Polis\Plugin\Contact\ContactPluginServiceProvider;

/**
 * Base test case for the standalone Unit suite.
 *
 * Backed by Orchestra Testbench so the plugin's contract wiring can be exercised
 * without a consuming Laravel application.
 */
abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            ContactPluginServiceProvider::class,
        ];
    }
}
