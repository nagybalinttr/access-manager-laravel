import { useState } from 'react';

export default function CopyButton({ value }: { value: string }) {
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
