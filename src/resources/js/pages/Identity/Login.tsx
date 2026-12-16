import { Head, Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

export default function Login() {
    const { status } = usePage().props;
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        post('/login', {
            onFinish: () => reset('password'),
        });
    }

    return (
        <>
            <Head title="Log in" />

            <div className="mx-auto max-w-sm rounded-xl bg-white p-8 shadow-sm">
                <h1 className="text-2xl font-semibold">Log in</h1>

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

                    <div>
                        <label htmlFor="password" className="block text-sm font-medium">
                            Password
                        </label>
                        <input
                            id="password"
                            type="password"
                            autoComplete="current-password"
                            value={data.password}
                            onChange={(event) => setData('password', event.target.value)}
                            className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                            required
                        />
                        {errors.password && <p className="mt-1 text-sm text-red-600">{errors.password}</p>}
                    </div>

                    <div className="text-right text-sm">
                        <Link href="/forgot-password" className="text-slate-600 underline">
                            Forgot your password?
                        </Link>
                    </div>

                    <button
                        type="submit"
                        disabled={processing}
                        className="w-full rounded-md bg-slate-900 px-4 py-2 text-white disabled:opacity-50"
                    >
                        Log in
                    </button>
                </form>

                <p className="mt-6 text-center text-sm text-slate-600">
                    No account yet?{' '}
                    <Link href="/register" className="font-medium text-slate-900 underline">
                        Register
                    </Link>
                </p>
            </div>
        </>
    );
}
