/**
 * Every request of a logged-in user extends the session (D7). Inertia
 * visits are noticed by the session timer itself; code that sends its own
 * request (e.g. with fetch) calls this after the response, so the timer
 * starts again too.
 */
export const SESSION_ACTIVITY_EVENT = 'session-activity';

export function notifySessionActivity(): void {
    window.dispatchEvent(new Event(SESSION_ACTIVITY_EVENT));
}
