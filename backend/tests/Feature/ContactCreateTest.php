<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Tests\Feature;

use Polis\Plugin\Contact\Models\Contact;
use Polis\Plugin\Contact\Tests\Application\ApplicationTestCase;

/**
 * POST /contact/contacts — create a contact. `name` is REQUIRED; everything else
 * is optional. Rules are pulled from the Contact model (create context).
 */
final class ContactCreateTest extends ApplicationTestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'owner_type' => 'user',
            'owner_id' => 1,
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'phone' => '+1-555-0100',
            'company' => 'Analytical Engines',
            'title' => 'Mathematician',
            'notes' => 'First programmer.',
            'metadata' => ['tags' => ['vip']],
        ], $overrides);
    }

    public function test_creates_a_contact_successfully(): void
    {
        $response = $this->postJson('contact/contacts', $this->payload());

        $response->assertCreated()
            ->assertJsonStructure(['contact' => ['id', 'name', 'email', 'owner_type', 'owner_id']])
            ->assertJsonPath('contact.name', 'Ada Lovelace')
            ->assertJsonPath('contact.owner_type', 'user');

        $this->assertDatabaseHas((new Contact)->getTable(), [
            'owner_type' => 'user',
            'owner_id' => 1,
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ]);
    }

    public function test_name_is_required(): void
    {
        $payload = $this->payload();
        unset($payload['name']);

        $this->postJson('contact/contacts', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_email_must_be_a_valid_email(): void
    {
        $this->postJson('contact/contacts', $this->payload(['email' => 'not-an-email']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_metadata_must_be_an_array(): void
    {
        $this->postJson('contact/contacts', $this->payload(['metadata' => 'nope']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('metadata');
    }

    public function test_name_must_not_exceed_max_length(): void
    {
        $this->postJson('contact/contacts', $this->payload(['name' => str_repeat('a', 256)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_phone_must_not_exceed_max_length(): void
    {
        $this->postJson('contact/contacts', $this->payload(['phone' => str_repeat('9', 65)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('phone');
    }

    public function test_metadata_is_persisted_as_an_array(): void
    {
        $response = $this->postJson('contact/contacts', $this->payload(['metadata' => ['k' => 'v']]));

        $id = $response->json('contact.id');
        $contact = Contact::query()->find($id);

        $this->assertSame(['k' => 'v'], $contact->metadata);
    }
}
