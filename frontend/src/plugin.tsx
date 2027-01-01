import { definePlugin, type PluginDefinition } from '@polisplatform/react';
import { IconAddressBook } from '@tabler/icons-react';
import { ContactBookPage } from './pages/ContactBookPage';
import { ContactDetailPage } from './pages/ContactDetailPage';
import { ContactCardWidget } from './widgets/ContactCardWidget';
import { ContactListWidget } from './widgets/ContactListWidget';

/**
 * The frontend contact plugin definition.
 *
 * `key` MUST equal the backend plugin key (`ContactPlugin::KEY = 'contact'`) so
 * the two halves of the plugin line up across the Polis plugin contract.
 *
 * Capabilities contributed:
 *   - navItems:   a "Contacts" sidebar entry → `/contacts`
 *   - routes:     `/contacts` (book) and `/contacts/:id` (detail)
 *   - components: the `contact_card` + `contact_list` component-tree widgets
 *
 * A consumer registers it once at bootstrap:
 *
 *   import contactPlugin from '@polisplatform/plugin-contact';
 *   import { registerPlugin } from '@polisplatform/react';
 *   registerPlugin(contactPlugin);
 */
export const contactPlugin: PluginDefinition = definePlugin({
  key: 'contact',
  name: 'Contact',
  version: '0.1.0',
  navItems: [
    {
      key: 'contacts',
      label: 'Contacts',
      icon: <IconAddressBook size={18} />,
      to: '/contacts',
      order: 40,
    },
  ],
  routes: [
    { path: '/contacts', element: <ContactBookPage /> },
    { path: '/contacts/:id', element: <ContactDetailPage /> },
  ],
  components: {
    contact_card: ContactCardWidget,
    contact_list: ContactListWidget,
  },
});

export default contactPlugin;
