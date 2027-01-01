<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Tests\Feature;

use Polis\Plugin\Contact\Models\Contact;
use Polis\Plugin\Contact\Tests\Application\ApplicationTestCase;

/**
 * PATCH /contact/contacts/{contact} — update an owned contact. Every field is
 * optional on update; present fields are validated for shape.
 */
final class ContactUpdateTest extends ApplicationTestCase
{
    private function contact(): Contact
    {
        return Contact::create([
            'owner_type' => 'user',
            'owner_id' => 1,
            'name' => 'Original',
            'email' => 'orig@example.com',
        ]);
    }

    public function test_updates_fields(): void
    {
        $contact = $this->contact();

        $this->patchJson("contact/contacts/{$contact->id}", [
            'owner_type' => 'user',
            'owner_id' => 1,
            'name' => 'Renamed',
            'company' => 'NewCo',
        ])->assertOk()->assertJsonPath('contact.name', 'Renamed');

        $this->assertDatabaseHas((new Contact)->getTable(), [
            'id' => $contact->id,
            'name' => 'Renamed',
            'company' => 'NewCo',
        ]);
    }

    public function test_name_may_be_omitted_on_update(): void
    {
        $contact = $this->contact();

        $this->patchJson("contact/contacts/{$contact->id}", [
            'owner_type' => 'user',
            'owner_id' => 1,
            'company' => 'Solo',
        ])->assertOk();

        $this->assertDatabaseHas((new Contact)->getTable(), [
            'id' => $contact->id,
            'name' => 'Original',
            'company' => 'Solo',
        ]);
    }

    public function test_invalid_email_is_rejected(): void
    {
        $contact = $this->contact();

        $this->patchJson("contact/contacts/{$contact->id}", [
            'owner_type' => 'user',
            'owner_id' => 1,
            'email' => 'nope',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }
}
