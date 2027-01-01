<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Tests\Feature;

use Polis\Plugin\Contact\Models\Contact;
use Polis\Plugin\Contact\Models\ContactLink;
use Polis\Plugin\Contact\Tests\Application\ApplicationTestCase;

/**
 * POST /contact/contacts/{contact}/links — attach a contact to a host record.
 * Idempotent; `linkable_type` is validated against the consumer's allow-list.
 */
final class ContactLinkAttachTest extends ApplicationTestCase
{
    private function contact(): Contact
    {
        return Contact::create(['owner_type' => 'user', 'owner_id' => 1, 'name' => 'Ada']);
    }

    public function test_attaches_a_link(): void
    {
        $contact = $this->contact();

        $this->postJson("contact/contacts/{$contact->id}/links", [
            'owner_type' => 'user',
            'owner_id' => 1,
            'linkable_type' => 'note',
            'linkable_id' => 42,
        ])->assertCreated()
            ->assertJsonPath('link.linkable_type', 'note')
            ->assertJsonPath('link.linkable_id', 42);

        $this->assertDatabaseHas((new ContactLink)->getTable(), [
            'contact_id' => $contact->id,
            'linkable_type' => 'note',
            'linkable_id' => 42,
        ]);
    }

    public function test_attach_is_idempotent(): void
    {
        $contact = $this->contact();
        $body = [
            'owner_type' => 'user',
            'owner_id' => 1,
            'linkable_type' => 'note',
            'linkable_id' => 42,
        ];

        $this->postJson("contact/contacts/{$contact->id}/links", $body)->assertCreated();
        $this->postJson("contact/contacts/{$contact->id}/links", $body)->assertCreated();

        $this->assertSame(1, ContactLink::query()->where('contact_id', $contact->id)->count());
    }

    public function test_rejects_a_linkable_type_not_in_the_allow_list(): void
    {
        $contact = $this->contact();

        $this->postJson("contact/contacts/{$contact->id}/links", [
            'owner_type' => 'user',
            'owner_id' => 1,
            'linkable_type' => 'secret_model',
            'linkable_id' => 1,
        ])->assertStatus(422)->assertJsonValidationErrors('linkable_type');
    }

    public function test_requires_linkable_type_and_id(): void
    {
        $contact = $this->contact();

        $this->postJson("contact/contacts/{$contact->id}/links", [
            'owner_type' => 'user',
            'owner_id' => 1,
        ])->assertStatus(422)->assertJsonValidationErrors(['linkable_type', 'linkable_id']);
    }

    public function test_linkable_id_must_be_a_positive_integer(): void
    {
        $contact = $this->contact();

        $this->postJson("contact/contacts/{$contact->id}/links", [
            'owner_type' => 'user',
            'owner_id' => 1,
            'linkable_type' => 'note',
            'linkable_id' => 0,
        ])->assertStatus(422)->assertJsonValidationErrors('linkable_id');
    }
}
