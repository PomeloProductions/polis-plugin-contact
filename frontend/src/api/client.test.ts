const dedupedGetMock = jest.fn();
const postMock = jest.fn();
const patchMock = jest.fn();
const deleteMock = jest.fn();

// Mirror the shared api instance polis-react exposes. The client under test
// imports `api` (default) + `dedupedGet` from this module.
jest.mock('@polisplatform/react/services/api', () => ({
  __esModule: true,
  default: {
    post: (...args: unknown[]) => postMock(...args),
    patch: (...args: unknown[]) => patchMock(...args),
    delete: (...args: unknown[]) => deleteMock(...args),
  },
  dedupedGet: (...args: unknown[]) => dedupedGetMock(...args),
}));

import {
  attachLink,
  contactsForLinkable,
  createContact,
  deleteContact,
  detachLink,
  getContact,
  listContacts,
  updateContact,
} from './client';

beforeEach(() => {
  [dedupedGetMock, postMock, patchMock, deleteMock].forEach((m) => m.mockReset());
});

describe('contact API client', () => {
  test('listContacts GETs /contact/contacts and unwraps the paginator', async () => {
    dedupedGetMock.mockResolvedValueOnce({
      data: { data: [{ id: 1, name: 'Ada' }], current_page: 1, per_page: 25, total: 1 },
    });

    const page = await listContacts({ search: 'ada', page: 2, per_page: 25 });

    expect(dedupedGetMock).toHaveBeenCalledWith('/contact/contacts', {
      params: { search: 'ada', page: 2, per_page: 25 },
    });
    expect(page.total).toBe(1);
    expect(page.data[0].name).toBe('Ada');
  });

  test('listContacts omits blank/absent params', async () => {
    dedupedGetMock.mockResolvedValueOnce({ data: { data: [], current_page: 1, per_page: 25, total: 0 } });

    await listContacts();

    expect(dedupedGetMock).toHaveBeenCalledWith('/contact/contacts', { params: {} });
  });

  test('createContact POSTs and unwraps { contact }', async () => {
    postMock.mockResolvedValueOnce({ data: { contact: { id: 7, name: 'Grace' } } });

    const contact = await createContact({ name: 'Grace' });

    expect(postMock).toHaveBeenCalledWith('/contact/contacts', { name: 'Grace' });
    expect(contact.id).toBe(7);
  });

  test('getContact GETs by id and normalizes nested links', async () => {
    dedupedGetMock.mockResolvedValueOnce({
      data: { contact: { id: 7, name: 'Grace', links: [{ id: 1, linkable_type: 'deal', linkable_id: 3 }] } },
    });

    const contact = await getContact(7);

    expect(dedupedGetMock).toHaveBeenCalledWith('/contact/contacts/7');
    expect(contact.links).toHaveLength(1);
    expect(contact.links?.[0].linkable_type).toBe('deal');
  });

  test('getContact also accepts a top-level links array', async () => {
    dedupedGetMock.mockResolvedValueOnce({
      data: { contact: { id: 7, name: 'Grace' }, links: [{ id: 2, linkable_type: 'note', linkable_id: 9 }] },
    });

    const contact = await getContact(7);

    expect(contact.links).toHaveLength(1);
    expect(contact.links?.[0].linkable_id).toBe(9);
  });

  test('updateContact PATCHes by id and unwraps { contact }', async () => {
    patchMock.mockResolvedValueOnce({ data: { contact: { id: 7, name: 'Grace H.' } } });

    const contact = await updateContact(7, { name: 'Grace H.' });

    expect(patchMock).toHaveBeenCalledWith('/contact/contacts/7', { name: 'Grace H.' });
    expect(contact.name).toBe('Grace H.');
  });

  test('deleteContact DELETEs by id and returns the boolean', async () => {
    deleteMock.mockResolvedValueOnce({ data: { deleted: true } });

    await expect(deleteContact(7)).resolves.toBe(true);
    expect(deleteMock).toHaveBeenCalledWith('/contact/contacts/7');
  });

  test('attachLink POSTs to the links subresource and unwraps { link }', async () => {
    postMock.mockResolvedValueOnce({ data: { link: { id: 1, contact_id: 7, linkable_type: 'deal', linkable_id: 3 } } });

    const link = await attachLink(7, { linkable_type: 'deal', linkable_id: 3 });

    expect(postMock).toHaveBeenCalledWith('/contact/contacts/7/links', {
      linkable_type: 'deal',
      linkable_id: 3,
    });
    expect(link.id).toBe(1);
  });

  test('detachLink DELETEs with the target in the request body', async () => {
    deleteMock.mockResolvedValueOnce({ data: { detached: true } });

    await expect(detachLink(7, { linkable_type: 'deal', linkable_id: 3 })).resolves.toBe(true);
    expect(deleteMock).toHaveBeenCalledWith('/contact/contacts/7/links', {
      data: { linkable_type: 'deal', linkable_id: 3 },
    });
  });

  test('contactsForLinkable GETs /contact/links and unwraps { contacts }', async () => {
    dedupedGetMock.mockResolvedValueOnce({ data: { contacts: [{ id: 1, name: 'Ada' }] } });

    const contacts = await contactsForLinkable({ linkable_type: 'deal', linkable_id: 3 });

    expect(dedupedGetMock).toHaveBeenCalledWith('/contact/links', {
      params: { linkable_type: 'deal', linkable_id: 3 },
    });
    expect(contacts).toHaveLength(1);
  });
});
