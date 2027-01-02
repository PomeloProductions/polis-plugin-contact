<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Policies;

use Illuminate\Database\Eloquent\Model;
use Polis\Plugin\Contact\Models\Contact;

/**
 * Authorization policy for contacts: an owner may manage ONLY its own contacts.
 *
 * Registered with Laravel's Gate via the plugin registrar's `policies()`. The
 * HTTP edge additionally enforces owner scoping directly (a cross-owner contact
 * is 404), so this policy is the declarative surface a consumer's own Gate-based
 * flows authorize against.
 *
 * The `$user` here is the authenticatable owning entity (User / Organization).
 * Ownership is matched on the polymorphic `owner_type` / `owner_id` the contact
 * carries.
 */
class ContactPolicy
{
    public const ACTION_VIEW = 'view';

    public const ACTION_CREATE = 'create';

    public const ACTION_UPDATE = 'update';

    public const ACTION_DELETE = 'delete';

    public function viewAny(Model $user): bool
    {
        return true;
    }

    public function view(Model $user, Contact $contact): bool
    {
        return $this->owns($user, $contact);
    }

    public function create(Model $user): bool
    {
        return true;
    }

    public function update(Model $user, Contact $contact): bool
    {
        return $this->owns($user, $contact);
    }

    public function delete(Model $user, Contact $contact): bool
    {
        return $this->owns($user, $contact);
    }

    /**
     * Whether the given authenticatable entity is the contact's owner. Matches
     * the stored `owner_type` against the entity's class (the same value the
     * controller's resolveOwner seam records for an authenticated principal).
     */
    protected function owns(Model $user, Contact $contact): bool
    {
        return $contact->owner_type === $user::class
            && (int) $contact->owner_id === (int) $user->getKey();
    }
}
