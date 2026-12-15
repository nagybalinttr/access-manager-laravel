import { Head, usePage } from '@inertiajs/react';

export default function Welcome() {
    const { appName } = usePage().props;

    return (
        <>
            <Head title="Welcome" />

            <div className="rounded-xl bg-white p-8 shadow-sm">
                <h1 className="text-2xl font-semibold">Welcome to {appName}</h1>
                <p className="mt-2 text-slate-600">
                    Laravel + Inertia + React + TypeScript is running.
                </p>
            </div>
        </>
    );
}
