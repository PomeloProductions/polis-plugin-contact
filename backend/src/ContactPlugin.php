<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact;

use Polis\Plugin\Contact\Contracts\ContactRepositoryContract;
use Polis\Plugin\Contact\Models\Contact;
use Polis\Plugin\Contact\Policies\ContactPolicy;
use Polis\Plugin\Contact\Repositories\ContactRepository;
use Polis\Plugins\PluginContract;
use Polis\Plugins\PluginManager;
use Polis\Plugins\PluginRegistrar;

/**
 * The Polis Contact plugin — an entity-agnostic address book.
 *
 * A consumer app opts in by listing this class in `config('plugins.enabled')`;
 * the polis-laravel {@see PluginManager} then calls {@see register()} once and
 * applies the declared capabilities. No provider hand-wiring is required.
 *
 * The plugin contributes owner-scoped contact cards plus polymorphic links to
 * any host-owned record. A contact is strictly an OWNED record (owned by an
 * authenticatable entity via owner_type/owner_id) — it is NOT itself an entity,
 * and the links it carries are plain morphs, never entity references.
 *
 * Deliberately does NOT declare statistics(): the address book keeps no tallies,
 * so the per-boot statistic seeder never runs.
 */
final class ContactPlugin implements PluginContract
{
    public const KEY = 'contact';

    public const VERSION = '0.1.0';

    public function key(): string
    {
        return self::KEY;
    }

    public function name(): string
    {
        return 'Contact';
    }

    public function version(): string
    {
        return self::VERSION;
    }

    /**
     * @return array<int, string>
     */
    public function capabilities(): array
    {
        return [
            'routes',
            'migrations',
            'bindings',
            'config',
            'validators',
            'policies',
        ];
    }

    public function register(PluginRegistrar $registrar): void
    {
        $registrar
            ->bindings([
                // Consumer override wins (App\...), else the package repository.
                ContactRepositoryContract::class => [
                    \App\Repositories\Contact\ContactRepository::class,
                    ContactRepository::class,
                ],
            ])
            ->migrations(dirname(__DIR__).'/database/migrations')
            ->routes(dirname(__DIR__).'/routes/contact.php', [
                'prefix' => 'contact',
                'middleware' => 'api-v1',
            ])
            ->config('defaults', require dirname(__DIR__).'/config/contact.php')
            ->policies([
                Contact::class => ContactPolicy::class,
            ]);
    }
}
