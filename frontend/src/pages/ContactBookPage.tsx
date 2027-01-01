import React, { useCallback, useEffect, useState } from 'react';
import {
  ActionIcon,
  Button,
  Group,
  Loader,
  Modal,
  Pagination,
  Stack,
  Table,
  Text,
  TextInput,
  Title,
} from '@mantine/core';
import { useDebouncedValue, useDisclosure } from '@mantine/hooks';
import { notifications } from '@mantine/notifications';
import { IconPencil, IconPlus, IconSearch, IconTrash } from '@tabler/icons-react';
import { useNavigate } from 'react-router-dom';
import {
  createContact,
  deleteContact,
  listContacts,
  updateContact,
} from '../api/client';
import { parseApiError } from '../util/errors';
import { ContactForm } from '../components/ContactForm';
import type { Contact, ContactInput } from '../types';

const PER_PAGE = 25;

/**
 * The contact book: a paginated, searchable list of the owner's contacts with
 * create / edit / delete. Mirrors PolisOS page conventions (Mantine Stack +
 * Table, modal-hosted form, notifications on success/failure).
 */
export function ContactBookPage(): React.ReactElement {
  const navigate = useNavigate();

  const [search, setSearch] = useState('');
  const [debouncedSearch] = useDebouncedValue(search, 300);
  const [page, setPage] = useState(1);

  const [contacts, setContacts] = useState<Contact[]>([]);
  const [total, setTotal] = useState(0);
  const [loading, setLoading] = useState(true);

  const [formOpened, formHandlers] = useDisclosure(false);
  const [editing, setEditing] = useState<Contact | null>(null);
  const [saving, setSaving] = useState(false);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string[]>>({});

  const load = useCallback(() => {
    setLoading(true);
    listContacts({ search: debouncedSearch || undefined, page, per_page: PER_PAGE })
      .then((result) => {
        setContacts(result.data);
        setTotal(result.total);
      })
      .catch((err) => {
        notifications.show({ color: 'red', message: parseApiError(err).message });
      })
      .finally(() => setLoading(false));
  }, [debouncedSearch, page]);

  useEffect(() => {
    load();
  }, [load]);

  // A new search resets to page 1.
  useEffect(() => {
    setPage(1);
  }, [debouncedSearch]);

  const openCreate = (): void => {
    setEditing(null);
    setFieldErrors({});
    formHandlers.open();
  };

  const openEdit = (contact: Contact): void => {
    setEditing(contact);
    setFieldErrors({});
    formHandlers.open();
  };

  const submit = async (input: ContactInput): Promise<void> => {
    setSaving(true);
    setFieldErrors({});
    try {
      if (editing) {
        await updateContact(editing.id, input);
        notifications.show({ color: 'green', message: 'Contact updated.' });
      } else {
        await createContact(input);
        notifications.show({ color: 'green', message: 'Contact created.' });
      }
      formHandlers.close();
      load();
    } catch (err) {
      const parsed = parseApiError(err);
      setFieldErrors(parsed.fieldErrors);
      if (parsed.message && Object.keys(parsed.fieldErrors).length === 0) {
        notifications.show({ color: 'red', message: parsed.message });
      }
    } finally {
      setSaving(false);
    }
  };

  const remove = async (contact: Contact): Promise<void> => {
    if (typeof window !== 'undefined' && !window.confirm(`Delete ${contact.name}?`)) return;
    try {
      await deleteContact(contact.id);
      notifications.show({ color: 'green', message: 'Contact deleted.' });
      // If we just emptied the last page, step back one.
      if (contacts.length === 1 && page > 1) {
        setPage((p) => p - 1);
      } else {
        load();
      }
    } catch (err) {
      notifications.show({ color: 'red', message: parseApiError(err).message });
    }
  };

  const totalPages = Math.max(1, Math.ceil(total / PER_PAGE));

  return (
    <Stack gap="md" p="md">
      <Group justify="space-between" align="center">
        <Title order={2}>Contacts</Title>
        <Button leftSection={<IconPlus size={16} />} onClick={openCreate}>
          New contact
        </Button>
      </Group>

      <TextInput
        placeholder="Search contacts…"
        value={search}
        onChange={(e) => setSearch(e.currentTarget.value)}
        leftSection={<IconSearch size={16} />}
      />

      {loading ? (
        <Group justify="center" p="xl">
          <Loader />
        </Group>
      ) : contacts.length === 0 ? (
        <Text c="dimmed" ta="center" p="xl">
          {debouncedSearch ? 'No contacts match your search.' : 'No contacts yet.'}
        </Text>
      ) : (
        <Table highlightOnHover>
          <Table.Thead>
            <Table.Tr>
              <Table.Th>Name</Table.Th>
              <Table.Th>Email</Table.Th>
              <Table.Th>Company</Table.Th>
              <Table.Th>Title</Table.Th>
              <Table.Th style={{ width: 96 }} />
            </Table.Tr>
          </Table.Thead>
          <Table.Tbody>
            {contacts.map((c) => (
              <Table.Tr
                key={c.id}
                style={{ cursor: 'pointer' }}
                onClick={() => navigate(`/contacts/${c.id}`)}
              >
                <Table.Td>{c.name}</Table.Td>
                <Table.Td>{c.email ?? '—'}</Table.Td>
                <Table.Td>{c.company ?? '—'}</Table.Td>
                <Table.Td>{c.title ?? '—'}</Table.Td>
                <Table.Td onClick={(e) => e.stopPropagation()}>
                  <Group gap="xs" justify="flex-end" wrap="nowrap">
                    <ActionIcon
                      variant="subtle"
                      aria-label={`Edit ${c.name}`}
                      onClick={() => openEdit(c)}
                    >
                      <IconPencil size={16} />
                    </ActionIcon>
                    <ActionIcon
                      variant="subtle"
                      color="red"
                      aria-label={`Delete ${c.name}`}
                      onClick={() => remove(c)}
                    >
                      <IconTrash size={16} />
                    </ActionIcon>
                  </Group>
                </Table.Td>
              </Table.Tr>
            ))}
          </Table.Tbody>
        </Table>
      )}

      {totalPages > 1 ? (
        <Group justify="center">
          <Pagination total={totalPages} value={page} onChange={setPage} />
        </Group>
      ) : null}

      <Modal
        opened={formOpened}
        onClose={formHandlers.close}
        title={editing ? 'Edit contact' : 'New contact'}
      >
        <ContactForm
          contact={editing}
          onSubmit={submit}
          onCancel={formHandlers.close}
          busy={saving}
          fieldErrors={fieldErrors}
        />
      </Modal>
    </Stack>
  );
}

export default ContactBookPage;
