<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Tests\Unit;

use Polis\Plugin\Contact\ContactPlugin;
use Polis\Plugin\Contact\Contracts\ContactRepositoryContract;
use Polis\Plugin\Contact\Models\Contact;
use Polis\Plugin\Contact\Policies\ContactPolicy;
use Polis\Plugin\Contact\Repositories\ContactRepository;
use Polis\Plugin\Contact\Tests\TestCase;
use Polis\Plugins\DefaultPluginRegistrar;
use Polis\Plugins\PluginContract;

/**
 * Proves the plugin satisfies the polis-laravel PluginContract and declares the
 * capabilities a consumer's PluginManager will apply.
 */
final class ContactPluginTest extends TestCase
{
    public function test_implements_the_polis_plugin_contract(): void
    {
        $this->assertInstanceOf(PluginContract::class, new ContactPlugin);
    }

    public function test_identity_metadata(): void
    {
        $plugin = new ContactPlugin;

        $this->assertSame('contact', $plugin->key());
        $this->assertSame('Contact', $plugin->name());
        $this->assertSame(ContactPlugin::VERSION, $plugin->version());
        $this->assertContains('routes', $plugin->capabilities());
        $this->assertContains('migrations', $plugin->capabilities());
        $this->assertContains('policies', $plugin->capabilities());
    }

    public function test_register_declares_migrations_routes_binding_config_and_policy(): void
    {
        $registrar = new DefaultPluginRegistrar('contact');
        (new ContactPlugin)->register($registrar);

        // Migration directory declared and real.
        $migrations = $registrar->getMigrations();
        $this->assertCount(1, $migrations);
        $this->assertDirectoryExists($migrations[0]);

        // Route file declared and real, under the "contact" prefix.
        $routes = $registrar->getRoutes();
        $this->assertCount(1, $routes);
        $this->assertFileExists($routes[0]['path']);
        $this->assertSame('contact', $routes[0]['opts']['prefix']);
        $this->assertSame('api-v1', $routes[0]['opts']['middleware']);

        // Repository binding declared (consumer-override-aware pair, package
        // default as the fallback).
        $bindings = $registrar->getBindings();
        $this->assertArrayHasKey(ContactRepositoryContract::class, $bindings);
        $this->assertSame(
            ContactRepository::class,
            $bindings[ContactRepositoryContract::class][1],
        );

        // Namespaced default config declared.
        $this->assertArrayHasKey('defaults', $registrar->getConfig());

        // Policy declared for the Contact model.
        $policies = $registrar->getPolicies();
        $this->assertArrayHasKey(Contact::class, $policies);
        $this->assertSame(ContactPolicy::class, $policies[Contact::class]);
    }

    public function test_does_not_declare_statistics(): void
    {
        $registrar = new DefaultPluginRegistrar('contact');
        (new ContactPlugin)->register($registrar);

        // The address book keeps no tallies, so the per-boot statistic seeder
        // must never run for this plugin.
        $this->assertSame([], $registrar->getStatistics());
    }
}
