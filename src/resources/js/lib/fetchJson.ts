import { notifySessionActivity } from '@/lib/sessionActivity';

/** The session has expired: the server answered 401. */
export class SessionExpiredError extends Error {}

/**
 * GET a JSON endpoint of the app with the session cookie. Every answer of
 * the server extended the session, so the header timer starts again (D7).
 */
export async function fetchJson<T>(url: string, signal?: AbortSignal): Promise<T> {
    const response = await fetch(url, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
        cache: 'no-store',
        signal,
    });

    if (response.status === 401) {
        throw new SessionExpiredError('Your session has expired.');
    }

    notifySessionActivity();

    if (!response.ok) {
        throw new Error(`The request failed (HTTP ${response.status}).`);
    }

    return (await response.json()) as T;
}
