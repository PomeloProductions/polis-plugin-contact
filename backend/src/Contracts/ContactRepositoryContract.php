<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Polis\Plugin\Contact\Models\Contact;
use Polis\Plugin\Contact\Models\ContactLink;
use Polis\Plugin\Contact\Repositories\ContactRepository;

/**
 * The owner-scoped persistence seam for contacts.
 *
 * EVERY method is scoped to an owner (an authenticatable entity identified by
 * `ownerType` + `ownerId`) so a contact belonging to one owner is never visible
 * to another. A consumer may bind its own implementation (App\…) over this
 * contract; the plugin ships {@see ContactRepository}
 * as the default.
 */
interface ContactRepositoryContract
{
    /**
     * A paginated, owner-scoped list of contacts, optionally filtered by a free
     * text `search` over name / email / phone / company.
     *
     * @return LengthAwarePaginator<int, Contact>
     */
    public function search(string $ownerType, int $ownerId, ?string $query = null, int $perPage = 25): LengthAwarePaginator;

    /**
     * Find a single contact by id, scoped to the owner. Returns null when the id
     * does not exist OR belongs to another owner (the two are indistinguishable
     * to a caller by design).
     */
    public function find(string $ownerType, int $ownerId, int $contactId): ?Contact;

    /**
     * Create a contact owned by the given owner.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(string $ownerType, int $ownerId, array $attributes): Contact;

    /**
     * Update an existing contact in place.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(Contact $contact, array $attributes): Contact;

    /**
     * Soft-delete a contact (and, via the FK cascade, its links).
     */
    public function delete(Contact $contact): void;

    /**
     * Idempotently link a contact to a host record. Re-attaching the same
     * linkable returns the existing link rather than creating a duplicate.
     */
    public function attachLink(Contact $contact, string $linkableType, int $linkableId): ContactLink;

    /**
     * Remove a contact's link to a host record. A no-op when the link is absent.
     */
    public function detachLink(Contact $contact, string $linkableType, int $linkableId): void;

    /**
     * The owner's contacts that are linked to a given host record.
     *
     * @return Collection<int, Contact>
     */
    public function contactsForLinkable(string $ownerType, int $ownerId, string $linkableType, int $linkableId): Collection;
}
