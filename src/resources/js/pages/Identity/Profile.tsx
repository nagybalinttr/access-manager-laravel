import { Head, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

type ProfileProps = {
    profile: {
        name: string;
        email: string;
        per_page: number;
    };
    perPageOptions: number[];
};

export default function Profile({ profile, perPageOptions }: ProfileProps) {
    const { status } = usePage().props;

    return (
        <>
            <Head title="Profile" />

            <h1 className="text-2xl font-semibold">Profile</h1>

            <div className="mt-6 grid gap-6 md:grid-cols-2">
                <ProfileInformationForm profile={profile} saved={status === 'profile-information-updated'} />
                <PasswordForm saved={status === 'password-updated'} />
                <PreferencesForm
                    perPage={profile.per_page}
                    options={perPageOptions}
                    saved={status === 'preferences-updated'}
                />
            </div>
        </>
    );
}

function ProfileInformationForm({ profile, saved }: { profile: ProfileProps['profile']; saved: boolean }) {
    const { data, setData, put, processing, errors } = useForm({
        name: profile.name,
        email: profile.email,
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        put('/user/profile-information', {
            errorBag: 'updateProfileInformation',
            preserveScroll: true,
        });
    }

    return (
        <form onSubmit={submit} className="space-y-4 rounded-xl bg-white p-6 shadow-sm">
            <h2 className="text-lg font-semibold">Profile information</h2>

            <div>
                <label htmlFor="name" className="block text-sm font-medium">
                    Name
                </label>
                <input
                    id="name"
                    type="text"
                    autoComplete="name"
                    value={data.name}
                    onChange={(event) => setData('name', event.target.value)}
                    className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                    required
                />
                {errors.name && <p className="mt-1 text-sm text-red-600">{errors.name}</p>}
            </div>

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
                />
                {errors.email && <p className="mt-1 text-sm text-red-600">{errors.email}</p>}
            </div>

            <div className="flex items-center gap-4">
                <button
                    type="submit"
                    disabled={processing}
                    className="rounded-md bg-slate-900 px-4 py-2 text-white disabled:opacity-50"
                >
                    Save
                </button>
                {saved && <p className="text-sm text-green-700">Saved.</p>}
            </div>
        </form>
    );
}

function PasswordForm({ saved }: { saved: boolean }) {
    const { data, setData, put, processing, errors, reset } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        put('/user/password', {
            errorBag: 'updatePassword',
            preserveScroll: true,
            onFinish: () => reset(),
        });
    }

    return (
        <form onSubmit={submit} className="space-y-4 rounded-xl bg-white p-6 shadow-sm">
            <h2 className="text-lg font-semibold">Change password</h2>

            <div>
                <label htmlFor="current_password" className="block text-sm font-medium">
                    Current password
                </label>
                <input
                    id="current_password"
                    type="password"
                    autoComplete="current-password"
                    value={data.current_password}
                    onChange={(event) => setData('current_password', event.target.value)}
                    className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                    required
                />
                {errors.current_password && (
                    <p className="mt-1 text-sm text-red-600">{errors.current_password}</p>
                )}
            </div>

            <div>
                <label htmlFor="password" className="block text-sm font-medium">
                    New password
                </label>
                <input
                    id="password"
                    type="password"
                    autoComplete="new-password"
                    value={data.password}
                    onChange={(event) => setData('password', event.target.value)}
                    className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                    required
                />
                {errors.password && <p className="mt-1 text-sm text-red-600">{errors.password}</p>}
            </div>

            <div>
                <label htmlFor="password_confirmation" className="block text-sm font-medium">
                    Confirm new password
                </label>
                <input
                    id="password_confirmation"
                    type="password"
                    autoComplete="new-password"
                    value={data.password_confirmation}
                    onChange={(event) => setData('password_confirmation', event.target.value)}
                    className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                    required
                />
            </div>

            <div className="flex items-center gap-4">
                <button
                    type="submit"
                    disabled={processing}
                    className="rounded-md bg-slate-900 px-4 py-2 text-white disabled:opacity-50"
                >
                    Change password
                </button>
                {saved && <p className="text-sm text-green-700">Password changed.</p>}
            </div>
        </form>
    );
}

function PreferencesForm({ perPage, options, saved }: { perPage: number; options: number[]; saved: boolean }) {
    const { data, setData, put, processing, errors } = useForm({
        per_page: perPage,
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        put('/profile/preferences', { preserveScroll: true });
    }

    return (
        <form onSubmit={submit} className="space-y-4 rounded-xl bg-white p-6 shadow-sm">
            <h2 className="text-lg font-semibold">Preferences</h2>

            <div>
                <label htmlFor="per_page" className="block text-sm font-medium">
                    Items per page
                </label>
                <select
                    id="per_page"
                    value={data.per_page}
                    onChange={(event) => setData('per_page', Number(event.target.value))}
                    className="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2"
                >
                    {options.map((option) => (
                        <option key={option} value={option}>
                            {option}
                        </option>
                    ))}
                </select>
                <p className="mt-1 text-sm text-slate-500">On the secrets and categories lists.</p>
                {errors.per_page && <p className="mt-1 text-sm text-red-600">{errors.per_page}</p>}
            </div>

            <div className="flex items-center gap-4">
                <button
                    type="submit"
                    disabled={processing}
                    className="rounded-md bg-slate-900 px-4 py-2 text-white disabled:opacity-50"
                >
                    Save
                </button>
                {saved && <p className="text-sm text-green-700">Saved.</p>}
            </div>
        </form>
    );
}
