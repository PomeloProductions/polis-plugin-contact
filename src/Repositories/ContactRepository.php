<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Polis\Plugin\Contact\Contracts\ContactRepositoryContract;
use Polis\Plugin\Contact\Models\Contact;
use Polis\Plugin\Contact\Models\ContactLink;

/**
 * Default, Eloquent-backed {@see ContactRepositoryContract}.
 *
 * Owner scoping is enforced in ONE place — {@see ownerScoped()} — and every read
 * path funnels through it, so no query can ever cross an owner boundary.
 */
class ContactRepository implements ContactRepositoryContract
{
    public function search(string $ownerType, int $ownerId, ?string $query = null, int $perPage = 25): LengthAwarePaginator
    {
        $builder = $this->ownerScoped($ownerType, $ownerId)
            ->latest('id');

        $term = $query !== null ? trim($query) : '';

        if ($term !== '') {
            $like = '%'.$this->escapeLike($term).'%';

            $builder->where(function (Builder $q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('company', 'like', $like);
            });
        }

        return $builder->paginate(max(1, $perPage));
    }

    public function find(string $ownerType, int $ownerId, int $contactId): ?Contact
    {
        return $this->ownerScoped($ownerType, $ownerId)
            ->whereKey($contactId)
            ->first();
    }

    public function create(string $ownerType, int $ownerId, array $attributes): Contact
    {
        $contact = new Contact;
        $contact->fill($this->fillable($attributes));
        $contact->owner_type = $ownerType;
        $contact->owner_id = $ownerId;
        $contact->save();

        return $contact;
    }

    public function update(Contact $contact, array $attributes): Contact
    {
        $contact->fill($this->fillable($attributes));
        $contact->save();

        return $contact;
    }

    public function delete(Contact $contact): void
    {
        $contact->delete();
    }

    public function attachLink(Contact $contact, string $linkableType, int $linkableId): ContactLink
    {
        /** @var ContactLink $link */
        $link = $contact->links()->firstOrCreate([
            'linkable_type' => $linkableType,
            'linkable_id' => $linkableId,
        ]);

        return $link;
    }

    public function detachLink(Contact $contact, string $linkableType, int $linkableId): void
    {
        $contact->links()
            ->where('linkable_type', $linkableType)
            ->where('linkable_id', $linkableId)
            ->delete();
    }

    public function contactsForLinkable(string $ownerType, int $ownerId, string $linkableType, int $linkableId): Collection
    {
        return $this->ownerScoped($ownerType, $ownerId)
            ->whereHas('links', function (Builder $q) use ($linkableType, $linkableId): void {
                $q->where('linkable_type', $linkableType)
                    ->where('linkable_id', $linkableId);
            })
            ->latest('id')
            ->get();
    }

    /**
     * The single owner-scoped base query every read path funnels through.
     *
     * @return Builder<Contact>
     */
    protected function ownerScoped(string $ownerType, int $ownerId): Builder
    {
        return Contact::query()
            ->where('owner_type', $ownerType)
            ->where('owner_id', $ownerId);
    }

    /**
     * Whitelist the attributes a caller may set. `owner_*` is never mass-set
     * here — it is bound explicitly in {@see create()}.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected function fillable(array $attributes): array
    {
        return array_intersect_key($attributes, array_flip([
            'name',
            'email',
            'phone',
            'company',
            'title',
            'notes',
            'metadata',
        ]));
    }

    /**
     * Escape the LIKE wildcards in a user-supplied term so they are matched
     * literally (the default escape character is a backslash).
     */
    protected function escapeLike(string $term): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
    }
}
