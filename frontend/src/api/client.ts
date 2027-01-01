/**
 * Typed API client for the contact plugin's backend surface.
 *
 * Every function talks to the host app's shared, authenticated axios instance
 * (`@polisplatform/react/services/api`) — the same instance polis-react's own
 * request classes use, so these calls inherit the fleet's auth header, token
 * refresh, loading counter, rate-limit handling and session-failure logout. We
 * never hand-roll `fetch`.
 *
 * The backend registers the routes under the `contact` prefix inside the
 * `api-v1` middleware group, and the shared `api` instance's `baseURL` already
 * carries the `/v1` prefix, so paths here are `/contact/...` (NOT `/v1/...`).
 *
 * Each function unwraps the axios response AND the backend's envelope, returning
 * a clean domain value, matching polis-react's `OrganizationRequests` style.
 */
import api, { dedupedGet } from '@polisplatform/react/services/api';
import type {
  Contact,
  ContactInput,
  ContactLink,
  LinkTarget,
  ListContactsParams,
  Paginated,
} from '../types';

/** Base path (relative to the shared api instance's `/v1` baseURL). */
const BASE = '/contact/contacts';

/**
 * Paginated, owner-scoped contact list with optional search. Uses `dedupedGet`
 * so concurrent identical list loads (e.g. a page + a picker) share one request.
 *
 * `GET contact/contacts?search=&page=&per_page=`
 */
export async function listContacts(
  params: ListContactsParams = {},
): Promise<Paginated<Contact>> {
  const query: Record<string, string | number> = {};
  if (params.search) query.search = params.search;
  if (params.page) query.page = params.page;
  if (params.per_page) query.per_page = params.per_page;

  const { data } = await dedupedGet(BASE, { params: query });
  return data as Paginated<Contact>;
}

/**
 * Create a contact.
 *
 * `POST contact/contacts` → `201 { contact }`
 */
export async function createContact(input: ContactInput): Promise<Contact> {
  const { data } = await api.post(BASE, input);
  return (data as { contact: Contact }).contact;
}

/**
 * Fetch one contact together with its links.
 *
 * `GET contact/contacts/{id}` → `{ contact, links }`
 *
 * The backend nests the loaded relation under `contact.links`; some callers may
 * also surface a top-level `links`. We normalize both into `contact.links`.
 */
export async function getContact(id: number): Promise<Contact> {
  const { data } = await dedupedGet(`${BASE}/${id}`);
  const body = data as { contact: Contact; links?: ContactLink[] };
  const contact = body.contact;
  const links = body.links ?? contact.links ?? [];
  return { ...contact, links };
}

/**
 * Update a contact's editable fields (partial).
 *
 * `PATCH contact/contacts/{id}` → `{ contact }`
 */
export async function updateContact(
  id: number,
  input: Partial<ContactInput>,
): Promise<Contact> {
  const { data } = await api.patch(`${BASE}/${id}`, input);
  return (data as { contact: Contact }).contact;
}

/**
 * Soft-delete a contact.
 *
 * `DELETE contact/contacts/{id}` → `{ deleted: true }`
 */
export async function deleteContact(id: number): Promise<boolean> {
  const { data } = await api.delete(`${BASE}/${id}`);
  return (data as { deleted: boolean }).deleted === true;
}

/**
 * Attach a polymorphic link from a contact to a host record. Idempotent on the
 * backend (re-attaching the same target is a no-op).
 *
 * `POST contact/contacts/{id}/links` → `201 { link }`
 */
export async function attachLink(id: number, target: LinkTarget): Promise<ContactLink> {
  const { data } = await api.post(`${BASE}/${id}/links`, target);
  return (data as { link: ContactLink }).link;
}

/**
 * Detach a polymorphic link from a contact.
 *
 * `DELETE contact/contacts/{id}/links` (body: target) → `{ detached: true }`
 */
export async function detachLink(id: number, target: LinkTarget): Promise<boolean> {
  const { data } = await api.delete(`${BASE}/${id}/links`, { data: target });
  return (data as { detached: boolean }).detached === true;
}

/**
 * The owner's contacts linked to a given host record.
 *
 * `GET contact/links?linkable_type=&linkable_id=` → `{ contacts }`
 */
export async function contactsForLinkable(target: LinkTarget): Promise<Contact[]> {
  const { data } = await dedupedGet('/contact/links', {
    params: { linkable_type: target.linkable_type, linkable_id: target.linkable_id },
  });
  return (data as { contacts: Contact[] }).contacts;
}
