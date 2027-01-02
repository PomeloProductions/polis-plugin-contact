<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Tests\Feature;

use Polis\Plugin\Contact\Models\Contact;
use Polis\Plugin\Contact\Tests\Application\ApplicationTestCase;

/**
 * DELETE /contact/contacts/{contact} — soft-delete an owned contact.
 */
final class ContactDeleteTest extends ApplicationTestCase
{
    public function test_soft_deletes_an_owned_contact(): void
    {
        $contact = Contact::create(['owner_type' => 'user', 'owner_id' => 1, 'name' => 'Gone']);

        $this->deleteJson("contact/contacts/{$contact->id}", [
            'owner_type' => 'user',
            'owner_id' => 1,
        ])->assertOk()->assertJsonPath('deleted', true);

        // Row retained but soft-deleted, and absent from the owner's list.
        $this->assertSoftDeleted((new Contact)->getTable(), ['id' => $contact->id]);

        $this->getJson('contact/contacts?owner_type=user&owner_id=1')
            ->assertOk()->assertJsonPath('total', 0);
    }

    public function test_returns_404_when_deleting_a_nonexistent_contact(): void
    {
        $this->deleteJson('contact/contacts/424242', [
            'owner_type' => 'user',
            'owner_id' => 1,
        ])->assertNotFound();
    }
}
