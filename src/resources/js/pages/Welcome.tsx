import { Head } from '@inertiajs/react';

type WelcomeProps = {
    appName: string;
};

export default function Welcome({ appName }: WelcomeProps) {
    return (
        <>
            <Head title="Welcome" />

            <main className="flex min-h-screen items-center justify-center bg-slate-50">
                <div className="rounded-xl bg-white p-8 shadow-sm">
                    <h1 className="text-2xl font-semibold text-slate-900">{appName}</h1>
                    <p className="mt-2 text-slate-600">
                        Laravel + Inertia + React + TypeScript is running.
                    </p>
                </div>
            </main>
        </>
    );
}
