<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * An arbitrary host-owned record a contact can be linked to. Deliberately has
 * nothing to do with the plugin's schema — it exists only to prove a contact
 * links to any host entity via its polymorphic (alias, id) identity. Registered
 * under the `note` morph alias and allow-listed by the dummy consumer.
 */
class Note extends Model
{
    protected $table = 'notes';

    protected $guarded = ['id'];
}
