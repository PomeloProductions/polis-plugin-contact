/**
 * TypeScript mirrors of the contact plugin's backend payloads.
 *
 * These match the `Polis\Plugin\Contact` HTTP surface (routes/contact.php,
 * ContactController) one-to-one. The plugin is entity-agnostic: a contact is an
 * owner-scoped record, and a link is a plain polymorphic pointer at an arbitrary
 * host record the consumer allow-lists.
 */

/** Free-form, host-defined metadata bag stored on a contact. */
export type ContactMetadata = Record<string, unknown>;

/**
 * A single owner-scoped contact card, exactly as the backend serializes the
 * `Contact` model. `email`/`phone`/`company`/`title`/`notes` are nullable;
 * `metadata` defaults to an empty object. `links` is only present on the
 * show/detail response (`GET contact/contacts/{id}`), where the backend loads
 * the relation.
 */
export interface Contact {
  id: number;
  owner_type: string;
  owner_id: number;
  name: string;
  email: string | null;
  phone: string | null;
  company: string | null;
  title: string | null;
  notes: string | null;
  metadata: ContactMetadata | null;
  created_at: string | null;
  updated_at: string | null;
  deleted_at: string | null;
  /** Present on the detail response; the records this contact is linked to. */
  links?: ContactLink[];
}

/** A polymorphic link from a contact to an arbitrary host-owned record. */
export interface ContactLink {
  id: number;
  contact_id: number;
  linkable_type: string;
  linkable_id: number;
  created_at?: string | null;
  updated_at?: string | null;
}

/**
 * The writable fields on a contact. `name` is required; everything else is
 * optional. Mirrors `StoreContactRequest` / `UpdateContactRequest`.
 */
export interface ContactInput {
  name: string;
  email?: string | null;
  phone?: string | null;
  company?: string | null;
  title?: string | null;
  notes?: string | null;
  metadata?: ContactMetadata;
}

/** Identifies a single polymorphic link target. */
export interface LinkTarget {
  linkable_type: string;
  linkable_id: number;
}

/** Query params for the paginated, owner-scoped contact list. */
export interface ListContactsParams {
  search?: string;
  page?: number;
  per_page?: number;
}

/**
 * The Laravel length-aware paginator shape the list endpoint returns. Only the
 * fields the UI relies on are typed; the raw paginator carries more.
 */
export interface Paginated<T> {
  data: T[];
  current_page: number;
  per_page: number;
  total: number;
  last_page?: number;
  from?: number | null;
  to?: number | null;
}
