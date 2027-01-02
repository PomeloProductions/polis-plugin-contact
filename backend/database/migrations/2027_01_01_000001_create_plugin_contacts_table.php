<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Polis\Plugin\Contact\Support\ContactTables;

/**
 * A single contact card — the GENERIC address-book record.
 *
 * A contact is OWNED BY an authenticatable entity (a User or an Organization)
 * through the polymorphic `owner_type` / `owner_id` pair — the exact shape the
 * host's own owned resources (Collection, Asset, Payment) use. The contact is
 * itself NOT an entity: it cannot log in and owns nothing; it is a plain record
 * the owner manages.
 *
 * Fields beyond `name` are all optional so a card can be as sparse as a single
 * name or as rich as a full CRM entry; `metadata` is a free-form JSON bag for
 * consumer-specific attributes the plugin never interprets.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create(ContactTables::contacts(), function (Blueprint $table): void {
            $table->id();

            // Polymorphic owner (an authenticatable entity — User / Organization).
            $table->string('owner_type');
            $table->unsignedBigInteger('owner_id');

            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('company')->nullable();
            $table->string('title')->nullable();
            $table->text('notes')->nullable();

            // Free-form consumer attributes; never interpreted by the plugin.
            $table->json('metadata')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['owner_type', 'owner_id'], 'plugin_contacts_owner_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(ContactTables::contacts());
    }
};
