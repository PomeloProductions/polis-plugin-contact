<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact;

use Illuminate\Support\ServiceProvider;
use Polis\Plugin\Contact\Contracts\ContactRepositoryContract;
use Polis\Plugin\Contact\Repositories\ContactRepository;

/**
 * Package service provider for the Contact plugin.
 *
 * Auto-registered via composer's `extra.laravel.providers`, so requiring the
 * package activates it. Its responsibilities are intentionally narrow: expose
 * the package's default config for publishing and provide a FALLBACK binding for
 * the repository so the contract resolves even in a consumer that uses the
 * repository directly without listing the plugin in `config('plugins.enabled')`.
 *
 * The canonical activation path — routes, migrations, the override-aware
 * repository binding, namespaced plugin config, and the policy — flows through
 * {@see ContactPlugin}'s {@see ContactPlugin::register()} applied by the
 * polis-laravel PluginManager when a consumer enables the plugin. This provider
 * does not duplicate that application; it only guarantees the repository is
 * resolvable and the config publishable.
 */
final class ContactPluginServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom($this->configPath(), 'plugin.contact.defaults');

        // Fallback binding. The plugin's register() installs the override-aware
        // binding (consumer App\... wins); this ensures the contract always
        // resolves even without the plugin enabled.
        if (! $this->app->bound(ContactRepositoryContract::class)) {
            $this->app->bind(ContactRepositoryContract::class, ContactRepository::class);
        }
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                $this->configPath() => $this->app->configPath('plugin/contact.php'),
            ], 'polis-plugin-contact-config');
        }
    }

    private function configPath(): string
    {
        return dirname(__DIR__).'/config/contact.php';
    }
}
