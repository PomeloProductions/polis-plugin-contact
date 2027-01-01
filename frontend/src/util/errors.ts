import { parseApiError as parse } from '@polisplatform/react/util/api-errors';

/**
 * Thin wrapper over polis-react's `parseApiError` that guarantees a non-null
 * `message` (falling back to a generic string) so callers can show a toast
 * unconditionally. Field-level errors are surfaced as-is.
 */
export interface ContactApiError {
  fieldErrors: Record<string, string[]>;
  message: string;
}

export function parseApiError(
  error: unknown,
  fallback = 'Something went wrong. Please try again.',
): ContactApiError {
  const parsed = parse(error, fallback);
  return {
    fieldErrors: parsed.fieldErrors ?? {},
    message: parsed.message ?? fallback,
  };
}
