import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { SESSION_ACTIVITY_EVENT } from '@/lib/sessionActivity';

/** The warning dialog opens this many seconds before the session expires. */
const WARNING_SECONDS = 120;

/**
 * Waited after the countdown ends before reloading, so the server has
 * surely expired the session too (its clock started a little earlier).
 */
const EXPIRY_GRACE_MS = 2000;

type SessionTimerProps = {
    /** Session lifetime in seconds (shared prop `sessionLifetime`). */
    lifetime: number;
};

/**
 * Shows the time left until the session expires for inactivity (D7), as
 * the legacy header did, and warns before it expires.
 *
 * The countdown starts again after every response: the server extends
 * the session on every request. When it ends, the encrypted page history
 * is cleared and the page is reloaded, which leads to the login page
 * (fixes L7: an idle tab no longer keeps the history key).
 *
 * Requests of other tabs also extend the session, but this tab does not
 * see them: then the reload only finds the session still alive.
 */
export default function SessionTimer({ lifetime }: SessionTimerProps) {
    const [deadline, setDeadline] = useState(() => Date.now() + lifetime * 1000);
    const [now, setNow] = useState(() => Date.now());
    const [dismissed, setDismissed] = useState(false);
    const [renewing, setRenewing] = useState(false);
    const expired = useRef(false);

    useEffect(() => {
        const restart = () => {
            setDeadline(Date.now() + lifetime * 1000);
            setDismissed(false);
        };

        // Every response the server sent extended the session: success,
        // validation errors, and error pages alike.
        const removeListeners = [
            router.on('success', restart),
            router.on('error', restart),
            router.on('httpException', restart),
        ];
        window.addEventListener(SESSION_ACTIVITY_EVENT, restart);

        return () => {
            removeListeners.forEach((remove) => remove());
            window.removeEventListener(SESSION_ACTIVITY_EVENT, restart);
        };
    }, [lifetime]);

    // The remaining time is computed from the clock, not by counting
    // ticks: browsers slow down timers in background tabs.
    useEffect(() => {
        const interval = window.setInterval(() => setNow(Date.now()), 1000);

        return () => window.clearInterval(interval);
    }, []);

    useEffect(() => {
        if (now >= deadline + EXPIRY_GRACE_MS && !expired.current) {
            expired.current = true;
            router.clearHistory();
            window.location.reload();
        }
    }, [now, deadline]);

    const secondsLeft = Math.max(0, Math.ceil((deadline - now) / 1000));
    const warning = secondsLeft <= WARNING_SECONDS;

    function stayLoggedIn() {
        setRenewing(true);
        // Any request extends the session; the success event restarts the timer.
        router.reload({ only: ['auth'], onFinish: () => setRenewing(false) });
    }

    return (
        <>
            <span
                className={`tabular-nums ${warning ? 'font-medium text-red-600' : ''}`}
                title="You are logged out after this time without any activity."
            >
                Time left: {formatDuration(secondsLeft)}
            </span>

            {warning && !dismissed && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
                    <div
                        role="alertdialog"
                        aria-modal="true"
                        aria-labelledby="session-timer-title"
                        aria-describedby="session-timer-time"
                        className="w-full max-w-sm rounded-xl bg-white p-6 text-center text-slate-900 shadow-lg"
                        onKeyDown={(event) => event.key === 'Escape' && setDismissed(true)}
                    >
                        <h2 id="session-timer-title" className="text-lg font-semibold">
                            Your session is about to expire
                        </h2>
                        <p id="session-timer-time" className="mt-2 text-slate-600">
                            You will be logged out in <span className="tabular-nums">{formatDuration(secondsLeft)}</span>.
                        </p>
                        <div className="mt-6 flex justify-center gap-3">
                            <button
                                type="button"
                                onClick={stayLoggedIn}
                                disabled={renewing}
                                autoFocus
                                className="rounded-md bg-slate-900 px-4 py-2 text-sm text-white disabled:opacity-50"
                            >
                                Stay logged in
                            </button>
                            <button
                                type="button"
                                onClick={() => setDismissed(true)}
                                className="rounded-md bg-white px-4 py-2 text-sm shadow-sm ring-1 ring-slate-300 hover:bg-slate-50"
                            >
                                Close
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}

/** 905 → "15:05", 3725 → "1:02:05". */
function formatDuration(totalSeconds: number): string {
    const hours = Math.floor(totalSeconds / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;
    const mmss = `${String(minutes).padStart(hours > 0 ? 2 : 1, '0')}:${String(seconds).padStart(2, '0')}`;

    return hours > 0 ? `${hours}:${mmss}` : mmss;
}
