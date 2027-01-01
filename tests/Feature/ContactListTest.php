<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Tests\Feature;

use Polis\Plugin\Contact\Models\Contact;
use Polis\Plugin\Contact\Tests\Application\ApplicationTestCase;

/**
 * GET /contact/contacts — owner-scoped, paginated list with an optional `search`
 * over name / email / phone / company.
 */
final class ContactListTest extends ApplicationTestCase
{
    private function makeContact(string $ownerType, int $ownerId, string $name, array $extra = []): Contact
    {
        return Contact::create(array_merge([
            'owner_type' => $ownerType,
            'owner_id' => $ownerId,
            'name' => $name,
        ], $extra));
    }

    public function test_lists_only_the_owners_contacts(): void
    {
        $this->makeContact('user', 1, 'Mine One');
        $this->makeContact('user', 1, 'Mine Two');
        $this->makeContact('user', 2, 'Theirs');

        $response = $this->getJson('contact/contacts?owner_type=user&owner_id=1');

        $response->assertOk()
            ->assertJsonStructure(['data', 'current_page', 'per_page', 'total'])
            ->assertJsonPath('total', 2);

        $names = array_column($response->json('data'), 'name');
        sort($names);
        $this->assertSame(['Mine One', 'Mine Two'], $names);
    }

    public function test_search_filters_by_name(): void
    {
        $this->makeContact('user', 1, 'Grace Hopper');
        $this->makeContact('user', 1, 'Ada Lovelace');

        $response = $this->getJson('contact/contacts?owner_type=user&owner_id=1&search=hopper');

        $response->assertOk()->assertJsonPath('total', 1);
        $this->assertSame('Grace Hopper', $response->json('data.0.name'));
    }

    public function test_search_matches_email_phone_and_company(): void
    {
        $this->makeContact('user', 1, 'A', ['email' => 'find-me@example.com']);
        $this->makeContact('user', 1, 'B', ['phone' => '555-7788']);
        $this->makeContact('user', 1, 'C', ['company' => 'Needle Corp']);
        $this->makeContact('user', 1, 'D', ['company' => 'Other']);

        $this->getJson('contact/contacts?owner_type=user&owner_id=1&search=find-me')
            ->assertOk()->assertJsonPath('total', 1);
        $this->getJson('contact/contacts?owner_type=user&owner_id=1&search=7788')
            ->assertOk()->assertJsonPath('total', 1);
        $this->getJson('contact/contacts?owner_type=user&owner_id=1&search=Needle')
            ->assertOk()->assertJsonPath('total', 1);
    }

    public function test_search_returns_nothing_for_an_unmatched_term(): void
    {
        $this->makeContact('user', 1, 'Grace Hopper');

        $this->getJson('contact/contacts?owner_type=user&owner_id=1&search=zzz-nomatch')
            ->assertOk()->assertJsonPath('total', 0);
    }

    public function test_respects_per_page(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->makeContact('user', 1, "C{$i}");
        }

        $this->getJson('contact/contacts?owner_type=user&owner_id=1&per_page=2')
            ->assertOk()
            ->assertJsonPath('per_page', 2)
            ->assertJsonPath('total', 5)
            ->assertJsonCount(2, 'data');
    }
}
