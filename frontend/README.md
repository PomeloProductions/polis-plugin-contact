# @polisplatform/plugin-contact

The **frontend half** of the Polis contact-book plugin. It registers the
contact-book UI with [polis-react](https://github.com/PomeloProductions/polis-react)'s
plugin system and is built against the backend API in this repo's root package
(`polis/plugin-contact`).

Like the other `@polisplatform/*` packages it ships its TypeScript `src/`
directly (no build step): `main`/`types` point at `src/index.ts`, and the
consumer's bundler compiles it. The only hard peer is `@polisplatform/react`
(plus Mantine + React).

## What it provides

| Export | Kind | Purpose |
| --- | --- | --- |
| `default` / `contactPlugin` | `PluginDefinition` | The `definePlugin({...})` manifest. `key === 'contact'` (matches the backend `ContactPlugin::KEY`). |
| `ContactPicker` | component | Async contact search-select. **The key reusable piece** — single or multi select via the `multiple` prop. |
| `ContactForm` | component | Presentational create/edit form. |
| `ContactBookPage` | page | Paginated + searchable list with create / edit / delete (route `/contacts`). |
| `ContactDetailPage` | page | One contact + its linked records (route `/contacts/:id`). |
| `ContactCardWidget` | widget | `component_type: 'contact_card'` — renders one card from `config_json.contact_id`. |
| `ContactListWidget` | widget | `component_type: 'contact_list'` — renders `config_json.contact_ids`, else owner-scoped. |
| `listContacts`, `createContact`, `getContact`, `updateContact`, `deleteContact`, `attachLink`, `detachLink`, `contactsForLinkable` | API client | Typed functions over every backend endpoint, via polis-react's shared `api` instance. |

## Registering the plugin

Register once at app bootstrap, before render:

```ts
import contactPlugin from '@polisplatform/plugin-contact';
import { registerPlugin } from '@polisplatform/react';

registerPlugin(contactPlugin);
```

`registerPlugin` fans the manifest out to polis-react's registries: the nav item
(`usePluginNavItems`), the routes (`usePluginRoutes`, spread into the app's
Router), and the `contact_card` / `contact_list` widgets (into
`defaultComponentRegistry`, so `PageRenderer` can resolve them).

## Reusing the ContactPicker

```tsx
import { ContactPicker } from '@polisplatform/plugin-contact';
import type { Contact } from '@polisplatform/plugin-contact';

// Single-select (e.g. link a todo to one contact):
<ContactPicker value={contact} onChange={(c) => setContact(c as Contact | null)} />

// Multi-select:
<ContactPicker multiple value={contacts} onChange={(c) => setContacts(c as Contact[])} />
```

It debounces input and queries `GET contact/contacts?search=` through the
shared api instance, so it inherits the fleet's auth, token refresh and
rate-limit handling.

## API base path

All calls are relative to the shared `api` instance's `baseURL` (which already
carries the `/v1` prefix), so paths are `/contact/...` — the backend registers
the routes under the `contact` prefix inside the `api-v1` middleware group.

## Development

```bash
npm install
npm run type-check   # tsc --noEmit
npm test             # jest (api client + ContactPicker)
```
