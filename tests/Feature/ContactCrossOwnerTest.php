<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Tests\Feature;

use Polis\Plugin\Contact\Models\Contact;
use Polis\Plugin\Contact\Models\ContactLink;
use Polis\Plugin\Contact\Tests\Application\ApplicationTestCase;

/**
 * Cross-owner isolation: owner 2 can never see, modify, delete, or link owner 1's
 * contacts. Every such attempt is indistinguishable from a missing record (404).
 */
final class ContactCrossOwnerTest extends ApplicationTestCase
{
    private function othersContact(): Contact
    {
        return Contact::create(['owner_type' => 'user', 'owner_id' => 1, 'name' => 'Owner One Contact']);
    }

    public function test_cannot_list_another_owners_contacts(): void
    {
        $this->othersContact();

        $this->getJson('contact/contacts?owner_type=user&owner_id=2')
            ->assertOk()->assertJsonPath('total', 0);
    }

    public function test_cannot_show_another_owners_contact(): void
    {
        $contact = $this->othersContact();

        $this->getJson("contact/contacts/{$contact->id}?owner_type=user&owner_id=2")
            ->assertNotFound();
    }

    public function test_cannot_update_another_owners_contact(): void
    {
        $contact = $this->othersContact();

        $this->patchJson("contact/contacts/{$contact->id}", [
            'owner_type' => 'user',
            'owner_id' => 2,
            'name' => 'Hijacked',
        ])->assertNotFound();

        $this->assertDatabaseHas((new Contact)->getTable(), [
            'id' => $contact->id,
            'name' => 'Owner One Contact',
        ]);
    }

    public function test_cannot_delete_another_owners_contact(): void
    {
        $contact = $this->othersContact();

        $this->deleteJson("contact/contacts/{$contact->id}", [
            'owner_type' => 'user',
            'owner_id' => 2,
        ])->assertNotFound();

        $this->assertDatabaseHas((new Contact)->getTable(), [
            'id' => $contact->id,
            'deleted_at' => null,
        ]);
    }

    public function test_cannot_link_another_owners_contact(): void
    {
        $contact = $this->othersContact();

        $this->postJson("contact/contacts/{$contact->id}/links", [
            'owner_type' => 'user',
            'owner_id' => 2,
            'linkable_type' => 'note',
            'linkable_id' => 1,
        ])->assertNotFound();

        $this->assertDatabaseMissing((new ContactLink)->getTable(), [
            'contact_id' => $contact->id,
        ]);
    }

    public function test_cannot_see_another_owners_contact_via_links_lookup(): void
    {
        $contact = $this->othersContact();
        $contact->links()->create(['linkable_type' => 'note', 'linkable_id' => 5]);

        $this->getJson('contact/links?owner_type=user&owner_id=2&linkable_type=note&linkable_id=5')
            ->assertOk()->assertJsonCount(0, 'contacts');
    }
}
