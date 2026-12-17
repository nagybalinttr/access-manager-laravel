import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';

type SecretsShowProps = {
    secret: {
        id: number;
        title: string;
        username: string | null;
        password: string;
        notes: string | null;
        category: {
            id: number;
            name: string;
        } | null;
    };
};

export default function SecretsShow({ secret }: SecretsShowProps) {
    const { status } = usePage().props;
    const [revealed, setRevealed] = useState(false);

    function destroy() {
        if (!confirm(`Delete the secret "${secret.title}"?`)) {
            return;
        }

        router.delete(`/secrets/${secret.id}`);
    }

    return (
        <>
            <Head title={secret.title} />

            <div className="mx-auto max-w-xl rounded-xl bg-white p-8 shadow-sm">
                {status && <p className="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-800">{status}</p>}

                <div className="flex items-start justify-between">
                    <h1 className="text-2xl font-semibold">{secret.title}</h1>
                    {secret.category && (
                        <span className="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">
                            {secret.category.name}
                        </span>
                    )}
                </div>

                <dl className="mt-6 space-y-4">
                    {secret.username && (
                        <Field label="Username">
                            <span className="font-mono">{secret.username}</span>
                            <CopyButton value={secret.username} />
                        </Field>
                    )}

                    <Field label="Password">
                        <span className="font-mono">{revealed ? secret.password : '••••••••••••'}</span>
                        <button
                            type="button"
                            onClick={() => setRevealed(!revealed)}
                            className="text-sm text-slate-600 underline"
                        >
                            {revealed ? 'Hide' : 'Show'}
                        </button>
                        <CopyButton value={secret.password} />
                    </Field>

                    {secret.notes && (
                        <div>
                            <dt className="text-sm font-medium text-slate-500">Notes</dt>
                            <dd className="mt-1 whitespace-pre-line">{secret.notes}</dd>
                        </div>
                    )}
                </dl>

                <div className="mt-8 flex items-center justify-between text-sm">
                    <Link href="/secrets" className="text-slate-600 underline">
                        Back to secrets
                    </Link>
                    <span className="flex gap-4">
                        <Link href={`/secrets/${secret.id}/edit`} className="text-slate-600 underline">
                            Edit
                        </Link>
                        <button type="button" onClick={destroy} className="text-red-600 underline">
                            Delete
                        </button>
                    </span>
                </div>
            </div>
        </>
    );
}

function Field({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div>
            <dt className="text-sm font-medium text-slate-500">{label}</dt>
            <dd className="mt-1 flex items-center gap-4">{children}</dd>
        </div>
    );
}

function CopyButton({ value }: { value: string }) {
    const [state, setState] = useState<'idle' | 'copied' | 'failed'>('idle');

    async function copy() {
        try {
            await navigator.clipboard.writeText(value);
            setState('copied');
        } catch {
            setState('failed');
        }

        setTimeout(() => setState('idle'), 2000);
    }

    return (
        <button type="button" onClick={copy} className="text-sm text-slate-600 underline">
            {state === 'copied' ? 'Copied' : state === 'failed' ? 'Copy failed' : 'Copy'}
        </button>
    );
}
