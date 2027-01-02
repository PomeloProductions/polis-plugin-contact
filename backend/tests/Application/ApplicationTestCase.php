<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Tests\Application;

use App\Models\Note;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase as OrchestraTestCase;
use Polis\Plugin\Contact\ContactPlugin;
use Polis\Plugin\Contact\ContactPluginServiceProvider;
use Polis\Plugins\PluginManager;
use Polis\Plugins\PluginServiceProvider;

/**
 * Base for the Application (Feature/Integration) suites.
 *
 * Boots the plugin the way a real consumer does: the contact plugin is listed in
 * config('plugins.enabled'), and the polis-laravel PluginServiceProvider (the
 * same provider a consumer gets) discovers it and applies its routes + loads its
 * migrations. The dummy consumer app under tests/Application supplies the owner
 * (User) and an arbitrary linkable entity (Note) so the plugin is exercised
 * against host-owned entities, exactly as it will be in production.
 *
 * The consumer's responsibilities are modelled here too: it registers the `note`
 * morph alias and allow-lists it in `plugin.contact.defaults.linkable_types`, so
 * a contact may be linked to a Note but nothing else.
 */
abstract class ApplicationTestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            // The plugin's own provider (fallback repository binding + config).
            ContactPluginServiceProvider::class,
            // The polis-laravel plugin manager provider — discovers enabled
            // plugins and applies routes/migrations/bindings/policies.
            PluginServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $config = $app->make('config');

        $config->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $config->set('database.default', 'testing');
        $config->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        // Enable the contact plugin, exactly as a consumer app would. Set BEFORE
        // the providers boot so the PluginManager discovers it when it applies
        // bindings/routes/migrations/policies.
        $config->set('plugins.enabled', [ContactPlugin::class]);

        // The consumer allow-lists which morph aliases a contact may link to.
        $config->set('plugin.contact.defaults.linkable_types', ['note']);

        // The plugin registers its routes under the "api-v1" middleware group;
        // register a minimal group so Testbench can resolve it.
        $app->make('router')->middlewareGroup('api-v1', [
            SubstituteBindings::class,
        ]);

        // The consumer's morph map: the `note` alias resolves to its Note model.
        Relation::morphMap([
            'note' => Note::class,
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Testbench's provider boot runs before getEnvironmentSetUp populates
        // plugins.enabled in some lifecycles, so the PluginManager can cache an
        // empty discovery. Reset it now (config is definitely set) and re-apply
        // the plugin's route groups so the endpoints are registered for the
        // Feature suite. (Migrations are loaded explicitly in
        // defineDatabaseMigrations.)
        $manager = $this->app->make(PluginManager::class);
        $manager->reset();
        $manager->applyRoutes();
        Route::getRoutes()->refreshNameLookups();
        Route::getRoutes()->refreshActionLookups();
    }

    protected function defineDatabaseMigrations(): void
    {
        // Dummy consumer app schema (owner + linkable entity).
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        // The contact plugin's own migrations. In production these auto-load via
        // the PluginManager; loading them explicitly here is deterministic for
        // the in-memory sqlite test DB.
        $this->loadMigrationsFrom(dirname(__DIR__, 2).'/database/migrations');
    }
}
