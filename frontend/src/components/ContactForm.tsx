import React, { useState } from 'react';
import { Button, Group, Stack, Textarea, TextInput } from '@mantine/core';
import type { Contact, ContactInput } from '../types';

export interface ContactFormProps {
  /** Existing contact when editing; omit for create. */
  contact?: Contact | null;
  /** Called with the validated, trimmed input. May be async. */
  onSubmit: (input: ContactInput) => void | Promise<void>;
  /** Cancel / dismiss. */
  onCancel?: () => void;
  /** Disable the whole form (e.g. while a parent request is in flight). */
  busy?: boolean;
  /** Per-field server errors, keyed by field name (`{ field: [msg] }`). */
  fieldErrors?: Record<string, string[]>;
}

function initial(contact?: Contact | null): ContactInput {
  return {
    name: contact?.name ?? '',
    email: contact?.email ?? '',
    phone: contact?.phone ?? '',
    company: contact?.company ?? '',
    title: contact?.title ?? '',
    notes: contact?.notes ?? '',
  };
}

function firstError(errors: ContactFormProps['fieldErrors'], field: string): string | undefined {
  return errors?.[field]?.[0];
}

/**
 * Presentational create/edit form for a contact. Only `name` is required; blank
 * optional fields are sent as `null` so the backend clears them.
 */
export function ContactForm({
  contact,
  onSubmit,
  onCancel,
  busy = false,
  fieldErrors,
}: ContactFormProps): React.ReactElement {
  const [values, setValues] = useState<ContactInput>(() => initial(contact));
  const [nameError, setNameError] = useState<string | null>(null);

  const set = (field: keyof ContactInput) => (event: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
    setValues((prev) => ({ ...prev, [field]: event.currentTarget.value }));
  };

  const handleSubmit = (event: React.FormEvent): void => {
    event.preventDefault();
    const name = (values.name ?? '').trim();
    if (!name) {
      setNameError('Name is required.');
      return;
    }
    setNameError(null);
    const clean = (v?: string | null): string | null => {
      const t = (v ?? '').trim();
      return t.length ? t : null;
    };
    void onSubmit({
      name,
      email: clean(values.email),
      phone: clean(values.phone),
      company: clean(values.company),
      title: clean(values.title),
      notes: clean(values.notes),
    });
  };

  return (
    <form onSubmit={handleSubmit}>
      <Stack gap="sm">
        <TextInput
          label="Name"
          required
          value={values.name}
          onChange={set('name')}
          disabled={busy}
          error={nameError ?? firstError(fieldErrors, 'name')}
          data-autofocus
        />
        <TextInput
          label="Email"
          type="email"
          value={values.email ?? ''}
          onChange={set('email')}
          disabled={busy}
          error={firstError(fieldErrors, 'email')}
        />
        <TextInput
          label="Phone"
          value={values.phone ?? ''}
          onChange={set('phone')}
          disabled={busy}
          error={firstError(fieldErrors, 'phone')}
        />
        <Group grow>
          <TextInput
            label="Company"
            value={values.company ?? ''}
            onChange={set('company')}
            disabled={busy}
            error={firstError(fieldErrors, 'company')}
          />
          <TextInput
            label="Title"
            value={values.title ?? ''}
            onChange={set('title')}
            disabled={busy}
            error={firstError(fieldErrors, 'title')}
          />
        </Group>
        <Textarea
          label="Notes"
          autosize
          minRows={2}
          value={values.notes ?? ''}
          onChange={set('notes')}
          disabled={busy}
          error={firstError(fieldErrors, 'notes')}
        />
        <Group justify="flex-end" mt="xs">
          {onCancel ? (
            <Button variant="default" onClick={onCancel} disabled={busy} type="button">
              Cancel
            </Button>
          ) : null}
          <Button type="submit" loading={busy}>
            {contact ? 'Save' : 'Create'}
          </Button>
        </Group>
      </Stack>
    </form>
  );
}

export default ContactForm;
