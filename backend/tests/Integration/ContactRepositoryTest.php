<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Tests\Integration;

use Polis\Plugin\Contact\Contracts\ContactRepositoryContract;
use Polis\Plugin\Contact\Models\Contact;
use Polis\Plugin\Contact\Repositories\ContactRepository;
use Polis\Plugin\Contact\Tests\Application\ApplicationTestCase;

/**
 * Exercises {@see ContactRepository} against a real (sqlite) DB: owner scoping,
 * search, soft-delete, and idempotent link attach/detach.
 */
final class ContactRepositoryTest extends ApplicationTestCase
{
    private ContactRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = new ContactRepository;
    }

    public function test_the_contract_resolves_to_the_package_repository(): void
    {
        $this->assertInstanceOf(
            ContactRepository::class,
            $this->app->make(ContactRepositoryContract::class),
        );
    }

    public function test_create_binds_the_owner(): void
    {
        $contact = $this->repo->create('user', 7, ['name' => 'Ada', 'email' => 'ada@example.com']);

        $this->assertSame('user', $contact->owner_type);
        $this->assertSame(7, $contact->owner_id);
        $this->assertDatabaseHas((new Contact)->getTable(), ['id' => $contact->id, 'owner_id' => 7]);
    }

    public function test_create_ignores_non_fillable_owner_overrides(): void
    {
        $contact = $this->repo->create('user', 7, [
            'name' => 'Ada',
            'owner_id' => 999,
            'owner_type' => 'organization',
        ]);

        $this->assertSame('user', $contact->owner_type);
        $this->assertSame(7, $contact->owner_id);
    }

    public function test_search_is_owner_scoped(): void
    {
        $this->repo->create('user', 1, ['name' => 'Mine']);
        $this->repo->create('user', 2, ['name' => 'Theirs']);

        $results = $this->repo->search('user', 1);

        $this->assertSame(1, $results->total());
        $this->assertSame('Mine', $results->first()->name);
    }

    public function test_search_matches_multiple_columns(): void
    {
        $this->repo->create('user', 1, ['name' => 'Ada', 'company' => 'Needle Corp']);
        $this->repo->create('user', 1, ['name' => 'Grace', 'email' => 'grace@ships.mil']);

        $this->assertSame(1, $this->repo->search('user', 1, 'needle')->total());
        $this->assertSame(1, $this->repo->search('user', 1, 'ships.mil')->total());
        $this->assertSame(0, $this->repo->search('user', 1, 'absent')->total());
    }

    public function test_find_is_owner_scoped(): void
    {
        $contact = $this->repo->create('user', 1, ['name' => 'Ada']);

        $this->assertNotNull($this->repo->find('user', 1, $contact->id));
        $this->assertNull($this->repo->find('user', 2, $contact->id));
    }

    public function test_update_changes_fields(): void
    {
        $contact = $this->repo->create('user', 1, ['name' => 'Old']);

        $this->repo->update($contact, ['name' => 'New', 'company' => 'NewCo']);

        $this->assertDatabaseHas((new Contact)->getTable(), [
            'id' => $contact->id,
            'name' => 'New',
            'company' => 'NewCo',
        ]);
    }

    public function test_delete_soft_deletes(): void
    {
        $contact = $this->repo->create('user', 1, ['name' => 'Gone']);

        $this->repo->delete($contact);

        $this->assertSoftDeleted((new Contact)->getTable(), ['id' => $contact->id]);
        $this->assertSame(0, $this->repo->search('user', 1)->total());
    }

    public function test_attach_link_is_idempotent(): void
    {
        $contact = $this->repo->create('user', 1, ['name' => 'Ada']);

        $first = $this->repo->attachLink($contact, 'note', 5);
        $second = $this->repo->attachLink($contact, 'note', 5);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, $contact->links()->count());
    }

    public function test_detach_link_removes_the_row(): void
    {
        $contact = $this->repo->create('user', 1, ['name' => 'Ada']);
        $this->repo->attachLink($contact, 'note', 5);

        $this->repo->detachLink($contact, 'note', 5);

        $this->assertSame(0, $contact->links()->count());
    }

    public function test_contacts_for_linkable_is_owner_scoped(): void
    {
        $mine = $this->repo->create('user', 1, ['name' => 'Mine']);
        $this->repo->attachLink($mine, 'note', 5);

        $theirs = $this->repo->create('user', 2, ['name' => 'Theirs']);
        $this->repo->attachLink($theirs, 'note', 5);

        $results = $this->repo->contactsForLinkable('user', 1, 'note', 5);

        $this->assertCount(1, $results);
        $this->assertSame('Mine', $results->first()->name);
    }
}
