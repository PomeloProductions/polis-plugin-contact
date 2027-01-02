<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Polis\Plugin\Contact\Support\ContactTables;

/**
 * A plugin-owned pivot linking a contact to an arbitrary host-owned record.
 *
 * The linked side is POLYMORPHIC (`linkable_type` + `linkable_id`) so the plugin
 * never declares a foreign key into the host's tables — it knows nothing about
 * what a contact is attached to. `linkable_type` carries a morph ALIAS, and only
 * aliases in the consumer's `linkable_types` allow-list are accepted at the HTTP
 * edge.
 *
 * The plugin-side `contact_id` IS a real foreign key (into the plugin's own
 * `plugin_contacts`) and cascades on delete, so removing a contact removes its
 * links. The unique index makes attach idempotent (one link per contact +
 * linkable).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create(ContactTables::contactLinks(), function (Blueprint $table): void {
            $table->id();

            $table->unsignedBigInteger('contact_id');

            // Polymorphic linked side — a plain morph, NOT an entity.
            $table->string('linkable_type');
            $table->unsignedBigInteger('linkable_id');

            $table->timestamps();

            $table->foreign('contact_id')
                ->references('id')
                ->on(ContactTables::contacts())
                ->cascadeOnDelete();

            $table->unique(
                ['contact_id', 'linkable_type', 'linkable_id'],
                'plugin_contact_links_unique'
            );
            $table->index(['linkable_type', 'linkable_id'], 'plugin_contact_links_linkable_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(ContactTables::contactLinks());
    }
};
