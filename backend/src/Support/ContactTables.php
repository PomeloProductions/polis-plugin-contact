<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Support;

/**
 * Resolves the plugin's table names, honouring an optional
 * `config('plugin.contact.defaults.table_prefix')` so a host app that already
 * owns a `plugin_contacts` table can namespace the plugin's tables and avoid a
 * collision.
 *
 * Kept as a static helper (not a model concern) so both migrations and models
 * resolve the SAME name from one place.
 */
final class ContactTables
{
    public const CONTACTS = 'plugin_contacts';

    public const CONTACT_LINKS = 'plugin_contact_links';

    public static function prefix(): string
    {
        // Resolve defensively: migrations may run before the config facade is
        // conveniently available in every context.
        if (function_exists('config')) {
            $prefix = config('plugin.contact.defaults.table_prefix');
            if (is_string($prefix)) {
                return $prefix;
            }
        }

        return '';
    }

    public static function contacts(): string
    {
        return self::prefix().self::CONTACTS;
    }

    public static function contactLinks(): string
    {
        return self::prefix().self::CONTACT_LINKS;
    }
}
