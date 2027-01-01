import React, { useEffect, useState } from 'react';
import { Anchor, Card, Group, Loader, Stack, Text } from '@mantine/core';
import { Link } from 'react-router-dom';
import type { ComponentProps } from '@polisplatform/react';
import { getContact } from '../api/client';
import { parseApiError } from '../util/errors';
import type { Contact } from '../types';

/**
 * Reads the `contact_id` out of a component's stored `config_json` (surfaced as
 * `config`). Accepts a number or a numeric string.
 */
function readContactId(config: Record<string, unknown>): number | null {
  const raw = config.contact_id;
  const n = typeof raw === 'string' ? Number(raw) : raw;
  return typeof n === 'number' && Number.isFinite(n) ? n : null;
}

/**
 * Component-tree widget (`component_type: 'contact_card'`). Renders a single
 * contact card resolved from `config_json.contact_id`.
 */
export function ContactCardWidget({ config }: ComponentProps): React.ReactElement {
  const contactId = readContactId(config);
  const [contact, setContact] = useState<Contact | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    if (contactId === null) {
      setLoading(false);
      return;
    }
    let active = true;
    setLoading(true);
    getContact(contactId)
      .then((c) => {
        if (active) setContact(c);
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
  }, [contactId]);

  if (contactId === null) {
    return (
      <Card withBorder padding="md">
        <Text size="sm" c="dimmed">
          No contact selected.
        </Text>
      </Card>
    );
  }

  if (loading) {
    return (
      <Card withBorder padding="md">
        <Group justify="center">
          <Loader size="sm" />
        </Group>
      </Card>
    );
  }

  if (error || !contact) {
    return (
      <Card withBorder padding="md">
        <Text size="sm" c="red">
          {error ?? 'Contact unavailable.'}
        </Text>
      </Card>
    );
  }

  return (
    <Card withBorder padding="md">
      <Stack gap={4}>
        <Anchor component={Link} to={`/contacts/${contact.id}`} fw={600}>
          {contact.name}
        </Anchor>
        {contact.title || contact.company ? (
          <Text size="sm" c="dimmed">
            {[contact.title, contact.company].filter(Boolean).join(' · ')}
          </Text>
        ) : null}
        {contact.email ? (
          <Anchor href={`mailto:${contact.email}`} size="sm">
            {contact.email}
          </Anchor>
        ) : null}
        {contact.phone ? <Text size="sm">{contact.phone}</Text> : null}
      </Stack>
    </Card>
  );
}

export default ContactCardWidget;
