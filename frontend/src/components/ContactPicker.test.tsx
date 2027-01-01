import React from 'react';
import { MantineProvider } from '@mantine/core';
import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

const listContactsMock = jest.fn();
jest.mock('../api/client', () => ({
  __esModule: true,
  listContacts: (...args: unknown[]) => listContactsMock(...args),
}));

import { ContactPicker } from './ContactPicker';
import type { Contact } from '../types';

function contact(id: number, name: string, email?: string): Contact {
  return {
    id,
    owner_type: 'user',
    owner_id: 1,
    name,
    email: email ?? null,
    phone: null,
    company: null,
    title: null,
    notes: null,
    metadata: null,
    created_at: null,
    updated_at: null,
    deleted_at: null,
  };
}

function page(data: Contact[]) {
  return { data, current_page: 1, per_page: 10, total: data.length };
}

function renderPicker(ui: React.ReactElement) {
  return render(<MantineProvider>{ui}</MantineProvider>);
}

beforeEach(() => {
  listContactsMock.mockReset();
});

describe('ContactPicker', () => {
  test('loads contacts on mount and shows them as options', async () => {
    listContactsMock.mockResolvedValue(page([contact(1, 'Ada Lovelace'), contact(2, 'Grace Hopper')]));

    renderPicker(<ContactPicker value={null} onChange={jest.fn()} debounceMs={0} />);

    expect(listContactsMock).toHaveBeenCalled();
    await userEvent.click(screen.getByPlaceholderText('Search contacts…'));
    await waitFor(() => expect(screen.getByText('Ada Lovelace')).toBeInTheDocument());
  });

  test('single-select emits the chosen contact', async () => {
    listContactsMock.mockResolvedValue(page([contact(1, 'Ada Lovelace'), contact(2, 'Grace Hopper')]));
    const onChange = jest.fn();

    renderPicker(<ContactPicker value={null} onChange={onChange} debounceMs={0} />);

    await userEvent.click(screen.getByPlaceholderText('Search contacts…'));
    await waitFor(() => expect(screen.getByText('Grace Hopper')).toBeInTheDocument());
    await userEvent.click(screen.getByText('Grace Hopper'));

    expect(onChange).toHaveBeenCalledWith(expect.objectContaining({ id: 2, name: 'Grace Hopper' }));
  });

  test('multi-select emits an array including the previous selection', async () => {
    listContactsMock.mockResolvedValue(page([contact(1, 'Ada Lovelace'), contact(2, 'Grace Hopper')]));
    const onChange = jest.fn();

    renderPicker(
      <ContactPicker multiple value={[contact(1, 'Ada Lovelace')]} onChange={onChange} debounceMs={0} />,
    );

    await userEvent.click(screen.getByPlaceholderText('Search contacts…'));
    await waitFor(() => expect(screen.getAllByText('Grace Hopper').length).toBeGreaterThan(0));
    await userEvent.click(screen.getByText('Grace Hopper'));

    expect(onChange).toHaveBeenCalledWith([
      expect.objectContaining({ id: 1 }),
      expect.objectContaining({ id: 2 }),
    ]);
  });

  test('re-queries as the search text changes', async () => {
    listContactsMock.mockResolvedValue(page([contact(1, 'Ada Lovelace')]));

    renderPicker(<ContactPicker value={null} onChange={jest.fn()} debounceMs={0} />);

    const input = screen.getByPlaceholderText('Search contacts…');
    await userEvent.type(input, 'grace');

    await waitFor(() =>
      expect(listContactsMock).toHaveBeenCalledWith(expect.objectContaining({ search: 'grace' })),
    );
  });
});
