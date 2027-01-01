/**
 * `@polisplatform/plugin-contact` — the frontend half of the Polis contact-book
 * plugin.
 *
 * Default export is the `definePlugin(...)` manifest; register it against
 * polis-react's plugin system at app bootstrap:
 *
 *   import contactPlugin from '@polisplatform/plugin-contact';
 *   import { registerPlugin } from '@polisplatform/react';
 *   registerPlugin(contactPlugin);
 *
 * It also exports the reusable `ContactPicker` (an async contact search-select),
 * the page components, the component-tree widgets, the typed API client, and the
 * payload types — so a consumer (e.g. PolisOS) can reuse the picker for a todo
 * link or a component-tree "add contact" flow, or call the API directly.
 */

// The plugin manifest (default + named).
export { contactPlugin, default } from './plugin';

// Reusable UI.
export { ContactPicker } from './components/ContactPicker';
export type { ContactPickerProps } from './components/ContactPicker';
export { ContactForm } from './components/ContactForm';
export type { ContactFormProps } from './components/ContactForm';

// Route pages.
export { ContactBookPage } from './pages/ContactBookPage';
export { ContactDetailPage } from './pages/ContactDetailPage';

// Component-tree widgets.
export { ContactCardWidget } from './widgets/ContactCardWidget';
export { ContactListWidget } from './widgets/ContactListWidget';

// Typed API client.
export {
  listContacts,
  createContact,
  getContact,
  updateContact,
  deleteContact,
  attachLink,
  detachLink,
  contactsForLinkable,
} from './api/client';

// Payload types.
export type {
  Contact,
  ContactLink,
  ContactInput,
  ContactMetadata,
  LinkTarget,
  ListContactsParams,
  Paginated,
} from './types';
