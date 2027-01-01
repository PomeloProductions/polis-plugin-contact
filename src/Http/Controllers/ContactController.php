<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Polis\Plugin\Contact\Contracts\ContactRepositoryContract;
use Polis\Plugin\Contact\Http\Requests\LinkContactRequest;
use Polis\Plugin\Contact\Http\Requests\StoreContactRequest;
use Polis\Plugin\Contact\Http\Requests\UpdateContactRequest;
use Polis\Plugin\Contact\Models\Contact;

/**
 * Generic HTTP surface for the address book: contact CRUD plus polymorphic
 * links.
 *
 * Owner identity is resolved via {@see resolveOwner()} — a protected seam a
 * consumer app overrides to bind contacts to its authenticated principal. The
 * default reads an authenticated user; absent one it falls back to explicit
 * owner_type / owner_id input, keeping the package runnable standalone and in
 * tests. EVERY query is owner-scoped, and a route-bound contact that belongs to
 * another owner is treated as not found.
 */
class ContactController extends Controller
{
    public function __construct(protected readonly ContactRepositoryContract $contacts) {}

    public function index(Request $request): JsonResponse
    {
        [$ownerType, $ownerId] = $this->resolveOwner($request);

        $perPage = (int) $request->integer('per_page', 25);
        $search = $request->filled('search') ? (string) $request->input('search') : null;

        return response()->json(
            $this->contacts->search($ownerType, $ownerId, $search, $perPage)
        );
    }

    public function store(StoreContactRequest $request): JsonResponse
    {
        [$ownerType, $ownerId] = $this->resolveOwner($request);

        $contact = $this->contacts->create($ownerType, $ownerId, $request->validated());

        return response()->json(['contact' => $contact], 201);
    }

    public function show(Request $request, Contact $contact): JsonResponse
    {
        $this->guardOwner($request, $contact);

        return response()->json(['contact' => $contact->load('links')]);
    }

    public function update(UpdateContactRequest $request, Contact $contact): JsonResponse
    {
        $this->guardOwner($request, $contact);

        $contact = $this->contacts->update($contact, $request->validated());

        return response()->json(['contact' => $contact]);
    }

    public function destroy(Request $request, Contact $contact): JsonResponse
    {
        $this->guardOwner($request, $contact);

        $this->contacts->delete($contact);

        return response()->json(['deleted' => true]);
    }

    public function attachLink(LinkContactRequest $request, Contact $contact): JsonResponse
    {
        $this->guardOwner($request, $contact);

        $link = $this->contacts->attachLink(
            $contact,
            (string) $request->input('linkable_type'),
            (int) $request->integer('linkable_id'),
        );

        return response()->json(['link' => $link], 201);
    }

    public function detachLink(LinkContactRequest $request, Contact $contact): JsonResponse
    {
        $this->guardOwner($request, $contact);

        $this->contacts->detachLink(
            $contact,
            (string) $request->input('linkable_type'),
            (int) $request->integer('linkable_id'),
        );

        return response()->json(['detached' => true]);
    }

    public function linksByLinkable(Request $request): JsonResponse
    {
        [$ownerType, $ownerId] = $this->resolveOwner($request);

        abort_if(! $request->filled('linkable_type'), 422, 'linkable_type is required.');
        abort_if(! $request->filled('linkable_id'), 422, 'linkable_id is required.');

        $contacts = $this->contacts->contactsForLinkable(
            $ownerType,
            $ownerId,
            (string) $request->input('linkable_type'),
            (int) $request->integer('linkable_id'),
        );

        return response()->json(['contacts' => $contacts]);
    }

    /**
     * Resolve the owner the contact belongs to. Override in a consumer to bind
     * to the authenticated principal.
     *
     * @return array{0: string, 1: int}
     */
    protected function resolveOwner(Request $request): array
    {
        $user = $request->user();
        if ($user !== null) {
            return [$user::class, (int) $user->getAuthIdentifier()];
        }

        return [
            (string) $request->input('owner_type', 'owner'),
            (int) $request->input('owner_id', 0),
        ];
    }

    /**
     * Ensure the route-bound contact belongs to the resolved owner; otherwise it
     * is invisible (404), so a contact is never readable or mutable across an
     * owner boundary.
     */
    protected function guardOwner(Request $request, Contact $contact): void
    {
        [$ownerType, $ownerId] = $this->resolveOwner($request);

        abort_unless(
            $contact->owner_type === $ownerType && (int) $contact->owner_id === $ownerId,
            404,
        );
    }
}
