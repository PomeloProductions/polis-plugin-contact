import React, { useEffect, useMemo, useRef, useState } from 'react';
import {
  Combobox,
  Group,
  Loader,
  Pill,
  PillsInput,
  Text,
  useCombobox,
} from '@mantine/core';
import { useDebouncedValue } from '@mantine/hooks';
import { listContacts } from '../api/client';
import type { Contact } from '../types';

/**
 * Props for {@link ContactPicker}.
 *
 * The picker is a controlled async search-select over the owner's contacts. It
 * is the plugin's key reusable primitive: PolisOS reuses it both for linking a
 * todo to a contact AND for choosing a contact when adding a contact widget to
 * the component tree.
 *
 * Single vs multi is chosen with `multiple`. The selection is always surfaced as
 * resolved {@link Contact} objects (not just ids) so the host can render and
 * persist whatever it needs:
 *   - `multiple` off → `onChange(contact | null)`
 *   - `multiple` on  → `onChange(contact[])`
 */
export interface ContactPickerProps {
  /** Allow choosing more than one contact. Defaults to `false` (single-select). */
  multiple?: boolean;
  /** Current selection. For single-select pass the chosen contact or `null`. */
  value?: Contact | Contact[] | null;
  /**
   * Called when the selection changes. The argument is a single `Contact | null`
   * when `multiple` is off, and a `Contact[]` when `multiple` is on.
   */
  onChange: (selection: Contact | Contact[] | null) => void;
  /** Field label. */
  label?: React.ReactNode;
  /** Placeholder shown in the search box. */
  placeholder?: string;
  /** Disable the control. */
  disabled?: boolean;
  /** Max results fetched per search. Defaults to 10. */
  perPage?: number;
  /** Debounce (ms) before a search fires. Defaults to 250. */
  debounceMs?: number;
  /** Whether the field is required (visual only). */
  required?: boolean;
  /** Field-level error message. */
  error?: React.ReactNode;
}

function toArray(value: ContactPickerProps['value']): Contact[] {
  if (!value) return [];
  return Array.isArray(value) ? value : [value];
}

/**
 * Async search-select over the owner's contacts. Renders a Mantine Combobox
 * backed by a debounced `GET contact/contacts?search=` query.
 */
export function ContactPicker({
  multiple = false,
  value,
  onChange,
  label,
  placeholder = 'Search contacts…',
  disabled = false,
  perPage = 10,
  debounceMs = 250,
  required = false,
  error,
}: ContactPickerProps): React.ReactElement {
  const selected = useMemo(() => toArray(value), [value]);
  const selectedIds = useMemo(() => new Set(selected.map((c) => c.id)), [selected]);

  const [search, setSearch] = useState('');
  const [debouncedSearch] = useDebouncedValue(search, debounceMs);
  const [options, setOptions] = useState<Contact[]>([]);
  const [loading, setLoading] = useState(false);

  const combobox = useCombobox({
    onDropdownClose: () => combobox.resetSelectedOption(),
  });

  // Track the latest request so an out-of-order response can't clobber a newer
  // one (classic search race).
  const requestSeq = useRef(0);

  useEffect(() => {
    let active = true;
    const seq = ++requestSeq.current;
    setLoading(true);
    listContacts({ search: debouncedSearch || undefined, per_page: perPage })
      .then((page) => {
        if (!active || seq !== requestSeq.current) return;
        setOptions(page.data);
      })
      .catch(() => {
        if (!active || seq !== requestSeq.current) return;
        setOptions([]);
      })
      .finally(() => {
        if (!active || seq !== requestSeq.current) return;
        setLoading(false);
      });
    return () => {
      active = false;
    };
  }, [debouncedSearch, perPage]);

  const emit = (next: Contact[]): void => {
    if (multiple) {
      onChange(next);
    } else {
      onChange(next[0] ?? null);
    }
  };

  const handleSelect = (contactId: string): void => {
    const picked =
      options.find((c) => String(c.id) === contactId) ??
      selected.find((c) => String(c.id) === contactId);
    if (!picked) return;

    if (multiple) {
      const exists = selectedIds.has(picked.id);
      emit(exists ? selected.filter((c) => c.id !== picked.id) : [...selected, picked]);
      setSearch('');
    } else {
      emit([picked]);
      setSearch('');
      combobox.closeDropdown();
    }
  };

  const removeSelected = (id: number): void => {
    emit(selected.filter((c) => c.id !== id));
  };

  const comboOptions = options.map((c) => (
      <Combobox.Option value={String(c.id)} key={c.id} active={selectedIds.has(c.id)}>
        <Group gap="xs" wrap="nowrap">
          <Text size="sm">{c.name}</Text>
          {c.email ? (
            <Text size="xs" c="dimmed">
              {c.email}
            </Text>
          ) : null}
        </Group>
      </Combobox.Option>
    ));

  const pills = multiple
    ? selected.map((c) => (
        <Pill key={c.id} withRemoveButton disabled={disabled} onRemove={() => removeSelected(c.id)}>
          {c.name}
        </Pill>
      ))
    : null;

  const singleLabel = !multiple && selected[0] ? selected[0].name : '';

  return (
    <Combobox
      store={combobox}
      disabled={disabled}
      onOptionSubmit={handleSelect}
      withinPortal={false}
    >
      <Combobox.Target>
        <PillsInput
          label={label}
          required={required}
          error={error}
          disabled={disabled}
          onClick={() => combobox.openDropdown()}
          rightSection={loading ? <Loader size="xs" /> : <Combobox.Chevron />}
        >
          <Pill.Group>
            {pills}
            <Combobox.EventsTarget>
              <PillsInput.Field
                value={search}
                placeholder={singleLabel || placeholder}
                disabled={disabled}
                onFocus={() => combobox.openDropdown()}
                onBlur={() => combobox.closeDropdown()}
                onChange={(event) => {
                  combobox.openDropdown();
                  combobox.updateSelectedOptionIndex();
                  setSearch(event.currentTarget.value);
                }}
                onKeyDown={(event) => {
                  if (event.key === 'Backspace' && search.length === 0 && multiple) {
                    event.preventDefault();
                    const last = selected[selected.length - 1];
                    if (last) removeSelected(last.id);
                  }
                }}
              />
            </Combobox.EventsTarget>
          </Pill.Group>
        </PillsInput>
      </Combobox.Target>

      <Combobox.Dropdown>
        <Combobox.Options>
          {comboOptions.length > 0 ? (
            comboOptions
          ) : (
            <Combobox.Empty>{loading ? 'Searching…' : 'No contacts found'}</Combobox.Empty>
          )}
        </Combobox.Options>
      </Combobox.Dropdown>
    </Combobox>
  );
}

export default ContactPicker;
