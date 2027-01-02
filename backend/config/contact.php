<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Contact plugin defaults
|--------------------------------------------------------------------------
|
| Merged under config('plugin.contact.defaults.*') by the plugin manager. A
| consumer can override any value from its own config/plugin/contact.php without
| touching the package. Every value here is a tunable of the generic address
| book — there is no domain vocabulary anywhere.
|
*/

return [
    // The plugin's table-name prefix. Tables ship as `plugin_contacts` and
    // `plugin_contact_links`. If a consumer app already owns one of these table
    // names, set a prefix (e.g. "polis_") to namespace the plugin's own tables
    // and avoid a collision.
    'table_prefix' => '',

    // Allow-list of morph aliases a contact may be linked to. A contact link's
    // `linkable_type` is validated against this list, so a contact can never be
    // linked to an arbitrary host model. The aliases MUST be registered in the
    // consumer's morph map (Relation::morphMap). Empty by default: a consumer
    // opts records in explicitly (e.g. ['deal', 'project']).
    'linkable_types' => [],
];
