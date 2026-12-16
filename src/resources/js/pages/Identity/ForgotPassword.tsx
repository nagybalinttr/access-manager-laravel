import { Head, Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

export default function ForgotPassword() {
    const { status } = usePage().props;
    const { data, setData, post, processing, errors } = useForm({
        email: '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        post('/forgot-password');
    }

    return (
        <>
            <Head title="Forgot password" />

            <div className="mx-auto max-w-sm rounded-xl bg-white p-8 shadow-sm">
                <h1 className="text-2xl font-semibold">Forgot password</h1>
                <p className="mt-2 text-sm text-slate-600">
                    Enter your email address and we will send you a link to choose a new password.
                </p>

                {status && <p className="mt-4 rounded-md bg-green-50 p-3 text-sm text-green-800">{status}</p>}

                <form onSubmit={submit} className="mt-6 space-y-4">
                    <div>
                        <label htmlFor="email" className="block text-sm font-medium">
                            Email
                        </label>
                        <input
                            id="email"
                            type="email"
                            autoComplete="username"
                            value={data.email}
                            onChange={(event) => setData('email', event.target.value)}
                            className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                            required
                            autoFocus
                        />
                        {errors.email && <p className="mt-1 text-sm text-red-600">{errors.email}</p>}
                    </div>

                    <button
                        type="submit"
                        disabled={processing}
                        className="w-full rounded-md bg-slate-900 px-4 py-2 text-white disabled:opacity-50"
                    >
                        Send reset link
                    </button>
                </form>

                <p className="mt-6 text-center text-sm text-slate-600">
                    <Link href="/login" className="font-medium text-slate-900 underline">
                        Back to log in
                    </Link>
                </p>
            </div>
        </>
    );
}
