<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Tests\Feature;

use Polis\Plugin\Contact\Models\Contact;
use Polis\Plugin\Contact\Tests\Application\ApplicationTestCase;

/**
 * GET /contact/links?linkable_type=&linkable_id= — the owner's contacts linked to
 * a given host record.
 */
final class ContactLinksByLinkableTest extends ApplicationTestCase
{
    private function linkedContact(int $ownerId, string $name, string $type, int $id): Contact
    {
        $contact = Contact::create(['owner_type' => 'user', 'owner_id' => $ownerId, 'name' => $name]);
        $contact->links()->create(['linkable_type' => $type, 'linkable_id' => $id]);

        return $contact;
    }

    public function test_returns_contacts_linked_to_the_linkable(): void
    {
        $this->linkedContact(1, 'Linked A', 'note', 5);
        $this->linkedContact(1, 'Linked B', 'note', 5);
        $this->linkedContact(1, 'Other note', 'note', 6);

        $response = $this->getJson('contact/links?owner_type=user&owner_id=1&linkable_type=note&linkable_id=5');

        $response->assertOk()->assertJsonCount(2, 'contacts');
        $names = array_column($response->json('contacts'), 'name');
        sort($names);
        $this->assertSame(['Linked A', 'Linked B'], $names);
    }

    public function test_is_owner_scoped(): void
    {
        $this->linkedContact(1, 'Mine', 'note', 5);
        $this->linkedContact(2, 'Theirs', 'note', 5);

        $this->getJson('contact/links?owner_type=user&owner_id=1&linkable_type=note&linkable_id=5')
            ->assertOk()->assertJsonCount(1, 'contacts')
            ->assertJsonPath('contacts.0.name', 'Mine');
    }

    public function test_requires_linkable_type_and_id(): void
    {
        $this->getJson('contact/links?owner_type=user&owner_id=1')
            ->assertStatus(422);
    }
}
