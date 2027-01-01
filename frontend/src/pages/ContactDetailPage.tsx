import React, { useCallback, useEffect, useState } from 'react';
import {
  Anchor,
  Badge,
  Button,
  Card,
  Group,
  Loader,
  Stack,
  Table,
  Text,
  Title,
} from '@mantine/core';
import { notifications } from '@mantine/notifications';
import { IconArrowLeft } from '@tabler/icons-react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { getContact } from '../api/client';
import { parseApiError } from '../util/errors';
import type { Contact } from '../types';

function Field({ label, value }: { label: string; value: React.ReactNode }): React.ReactElement {
  return (
    <Group gap="xs" wrap="nowrap">
      <Text size="sm" fw={600} w={96} c="dimmed">
        {label}
      </Text>
      <Text size="sm">{value || '—'}</Text>
    </Group>
  );
}

/**
 * Detail view for a single contact: its card fields plus the host records it is
 * linked to. `id` comes from the `/contacts/:id` route param.
 */
export function ContactDetailPage(): React.ReactElement {
  const params = useParams<{ id: string }>();
  const navigate = useNavigate();
  const id = Number(params.id);

  const [contact, setContact] = useState<Contact | null>(null);
  const [loading, setLoading] = useState(true);

  const load = useCallback(() => {
    if (!Number.isFinite(id)) {
      setLoading(false);
      return;
    }
    setLoading(true);
    getContact(id)
      .then(setContact)
      .catch((err) => notifications.show({ color: 'red', message: parseApiError(err).message }))
      .finally(() => setLoading(false));
  }, [id]);

  useEffect(() => {
    load();
  }, [load]);

  if (loading) {
    return (
      <Group justify="center" p="xl">
        <Loader />
      </Group>
    );
  }

  if (!contact) {
    return (
      <Stack gap="md" p="md">
        <Text c="dimmed">Contact not found.</Text>
        <Button
          variant="subtle"
          leftSection={<IconArrowLeft size={16} />}
          onClick={() => navigate('/contacts')}
        >
          Back to contacts
        </Button>
      </Stack>
    );
  }

  const links = contact.links ?? [];
  const metadataEntries = Object.entries(contact.metadata ?? {});

  return (
    <Stack gap="md" p="md">
      <Group justify="space-between" align="center">
        <Button
          variant="subtle"
          leftSection={<IconArrowLeft size={16} />}
          onClick={() => navigate('/contacts')}
        >
          Contacts
        </Button>
      </Group>

      <Card withBorder padding="lg">
        <Stack gap="xs">
          <Title order={2}>{contact.name}</Title>
          <Field
            label="Email"
            value={contact.email ? <Anchor href={`mailto:${contact.email}`}>{contact.email}</Anchor> : ''}
          />
          <Field label="Phone" value={contact.phone} />
          <Field label="Company" value={contact.company} />
          <Field label="Title" value={contact.title} />
          <Field label="Notes" value={contact.notes} />
        </Stack>
      </Card>

      {metadataEntries.length > 0 ? (
        <Card withBorder padding="lg">
          <Stack gap="xs">
            <Title order={4}>Metadata</Title>
            {metadataEntries.map(([key, value]) => (
              <Field key={key} label={key} value={String(value)} />
            ))}
          </Stack>
        </Card>
      ) : null}

      <Card withBorder padding="lg">
        <Stack gap="sm">
          <Group justify="space-between">
            <Title order={4}>Linked records</Title>
            <Badge variant="light">{links.length}</Badge>
          </Group>
          {links.length === 0 ? (
            <Text c="dimmed" size="sm">
              This contact is not linked to anything yet.
            </Text>
          ) : (
            <Table>
              <Table.Thead>
                <Table.Tr>
                  <Table.Th>Type</Table.Th>
                  <Table.Th>Record</Table.Th>
                </Table.Tr>
              </Table.Thead>
              <Table.Tbody>
                {links.map((link) => (
                  <Table.Tr key={link.id}>
                    <Table.Td>{link.linkable_type}</Table.Td>
                    <Table.Td>#{link.linkable_id}</Table.Td>
                  </Table.Tr>
                ))}
              </Table.Tbody>
            </Table>
          )}
        </Stack>
      </Card>

      <Text size="xs" c="dimmed">
        <Anchor component={Link} to="/contacts">
          Back to all contacts
        </Anchor>
      </Text>
    </Stack>
  );
}

export default ContactDetailPage;
