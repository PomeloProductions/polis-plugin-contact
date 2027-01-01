<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Tests\Feature;

use Polis\Plugin\Contact\Models\Contact;
use Polis\Plugin\Contact\Models\ContactLink;
use Polis\Plugin\Contact\Tests\Application\ApplicationTestCase;

/**
 * DELETE /contact/contacts/{contact}/links — remove a contact's link to a host
 * record. A no-op when the link is absent.
 */
final class ContactLinkDetachTest extends ApplicationTestCase
{
    private function contact(): Contact
    {
        return Contact::create(['owner_type' => 'user', 'owner_id' => 1, 'name' => 'Ada']);
    }

    public function test_detaches_a_link(): void
    {
        $contact = $this->contact();
        $contact->links()->create(['linkable_type' => 'note', 'linkable_id' => 42]);

        $this->deleteJson("contact/contacts/{$contact->id}/links", [
            'owner_type' => 'user',
            'owner_id' => 1,
            'linkable_type' => 'note',
            'linkable_id' => 42,
        ])->assertOk()->assertJsonPath('detached', true);

        $this->assertDatabaseMissing((new ContactLink)->getTable(), [
            'contact_id' => $contact->id,
            'linkable_type' => 'note',
            'linkable_id' => 42,
        ]);
    }

    public function test_detach_is_a_noop_when_the_link_is_absent(): void
    {
        $contact = $this->contact();

        $this->deleteJson("contact/contacts/{$contact->id}/links", [
            'owner_type' => 'user',
            'owner_id' => 1,
            'linkable_type' => 'note',
            'linkable_id' => 999,
        ])->assertOk()->assertJsonPath('detached', true);
    }

    public function test_requires_linkable_type_and_id(): void
    {
        $contact = $this->contact();

        $this->deleteJson("contact/contacts/{$contact->id}/links", [
            'owner_type' => 'user',
            'owner_id' => 1,
        ])->assertStatus(422)->assertJsonValidationErrors(['linkable_type', 'linkable_id']);
    }
}
