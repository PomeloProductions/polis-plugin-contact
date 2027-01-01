import React, { useEffect, useState } from 'react';
import { Anchor, Card, Group, Loader, Stack, Text, Title } from '@mantine/core';
import { Link } from 'react-router-dom';
import type { ComponentProps } from '@polisplatform/react';
import { getContact, listContacts } from '../api/client';
import { parseApiError } from '../util/errors';
import type { Contact } from '../types';

/** Reads an array of contact ids out of `config_json.contact_ids`. */
function readContactIds(config: Record<string, unknown>): number[] | null {
  const raw = config.contact_ids;
  if (!Array.isArray(raw)) return null;
  const ids = raw
    .map((v) => (typeof v === 'string' ? Number(v) : v))
    .filter((v): v is number => typeof v === 'number' && Number.isFinite(v));
  return ids;
}

function readLimit(config: Record<string, unknown>): number {
  const raw = config.limit;
  const n = typeof raw === 'string' ? Number(raw) : raw;
  return typeof n === 'number' && Number.isFinite(n) && n > 0 ? n : 10;
}

/**
 * Component-tree widget (`component_type: 'contact_list'`). Renders a list of
 * contacts. When `config_json.contact_ids` is provided it renders exactly those;
 * otherwise it falls back to the owner's contacts (first `config.limit`, default
 * 10).
 */
export function ContactListWidget({ config }: ComponentProps): React.ReactElement {
  const explicitIds = readContactIds(config);
  const limit = readLimit(config);
  const title = typeof config.title === 'string' ? config.title : 'Contacts';

  const [contacts, setContacts] = useState<Contact[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    setLoading(true);
    setError(null);

    const fetcher =
      explicitIds && explicitIds.length > 0
        ? Promise.all(explicitIds.map((id) => getContact(id)))
        : listContacts({ per_page: limit }).then((page) => page.data);

    fetcher
      .then((list) => {
        if (active) setContacts(list);
      })
      .catch((err) => {
        if (active) setError(parseApiError(err).message);
      })
      .finally(() => {
        if (active) setLoading(false);
      });

    return () => {
      active = false;
    };
    // explicitIds is derived fresh each render; compare by value via JSON key.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [JSON.stringify(explicitIds), limit]);

  return (
    <Card withBorder padding="md">
      <Stack gap="sm">
        <Title order={5}>{title}</Title>
        {loading ? (
          <Group justify="center">
            <Loader size="sm" />
          </Group>
        ) : error ? (
          <Text size="sm" c="red">
            {error}
          </Text>
        ) : contacts.length === 0 ? (
          <Text size="sm" c="dimmed">
            No contacts.
          </Text>
        ) : (
          <Stack gap={4}>
            {contacts.map((c) => (
              <Group key={c.id} justify="space-between" wrap="nowrap">
                <Anchor component={Link} to={`/contacts/${c.id}`} size="sm">
                  {c.name}
                </Anchor>
                {c.email ? (
                  <Text size="xs" c="dimmed">
                    {c.email}
                  </Text>
                ) : null}
              </Group>
            ))}
          </Stack>
        )}
      </Stack>
    </Card>
  );
}

export default ContactListWidget;
