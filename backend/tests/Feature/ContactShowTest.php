<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Tests\Feature;

use Polis\Plugin\Contact\Models\Contact;
use Polis\Plugin\Contact\Tests\Application\ApplicationTestCase;

/**
 * GET /contact/contacts/{contact} — show a single owner-scoped contact, with its
 * links eager-loaded.
 */
final class ContactShowTest extends ApplicationTestCase
{
    public function test_shows_an_owned_contact_with_links(): void
    {
        $contact = Contact::create(['owner_type' => 'user', 'owner_id' => 1, 'name' => 'Ada']);
        $contact->links()->create(['linkable_type' => 'note', 'linkable_id' => 7]);

        $this->getJson("contact/contacts/{$contact->id}?owner_type=user&owner_id=1")
            ->assertOk()
            ->assertJsonPath('contact.id', $contact->id)
            ->assertJsonPath('contact.name', 'Ada')
            ->assertJsonPath('contact.links.0.linkable_type', 'note')
            ->assertJsonPath('contact.links.0.linkable_id', 7);
    }

    public function test_returns_404_for_a_nonexistent_contact(): void
    {
        $this->getJson('contact/contacts/999999?owner_type=user&owner_id=1')
            ->assertNotFound();
    }
}
