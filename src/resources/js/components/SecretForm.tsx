import { Link } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { generatePassword } from '@/lib/generatePassword';

export type SecretFormData = {
    title: string;
    username: string;
    password: string;
    notes: string;
    category_id: string;
};

type SecretFormProps = {
    data: SecretFormData;
    setData: <K extends keyof SecretFormData>(key: K, value: SecretFormData[K]) => void;
    errors: Partial<Record<keyof SecretFormData, string>>;
    processing: boolean;
    categories: { id: number; name: string }[];
    submitLabel: string;
    cancelHref: string;
    onSubmit: () => void;
};

const inputClass = 'mt-1 w-full rounded-md border border-slate-300 px-3 py-2';

export default function SecretForm({
    data,
    setData,
    errors,
    processing,
    categories,
    submitLabel,
    cancelHref,
    onSubmit,
}: SecretFormProps) {
    const [revealed, setRevealed] = useState(false);

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        onSubmit();
    }

    function generate() {
        setData('password', generatePassword());
        setRevealed(true);
    }

    return (
        <form onSubmit={submit} className="mt-6 space-y-4">
            <div>
                <label htmlFor="title" className="block text-sm font-medium">
                    Title
                </label>
                <input
                    id="title"
                    type="text"
                    value={data.title}
                    onChange={(event) => setData('title', event.target.value)}
                    className={inputClass}
                    maxLength={255}
                    required
                    autoFocus
                />
                {errors.title && <p className="mt-1 text-sm text-red-600">{errors.title}</p>}
            </div>

            <div>
                <label htmlFor="category_id" className="block text-sm font-medium">
                    Category
                </label>
                <select
                    id="category_id"
                    value={data.category_id}
                    onChange={(event) => setData('category_id', event.target.value)}
                    className={`${inputClass} bg-white`}
                >
                    <option value="">No category</option>
                    {categories.map((category) => (
                        <option key={category.id} value={category.id}>
                            {category.name}
                        </option>
                    ))}
                </select>
                {errors.category_id && <p className="mt-1 text-sm text-red-600">{errors.category_id}</p>}
            </div>

            <div>
                <label htmlFor="username" className="block text-sm font-medium">
                    Username
                </label>
                <input
                    id="username"
                    type="text"
                    autoComplete="off"
                    value={data.username}
                    onChange={(event) => setData('username', event.target.value)}
                    className={inputClass}
                    maxLength={255}
                />
                {errors.username && <p className="mt-1 text-sm text-red-600">{errors.username}</p>}
            </div>

            <div>
                <label htmlFor="password" className="block text-sm font-medium">
                    Password
                </label>
                <div className="flex items-center gap-2">
                    <input
                        id="password"
                        type={revealed ? 'text' : 'password'}
                        autoComplete="new-password"
                        value={data.password}
                        onChange={(event) => setData('password', event.target.value)}
                        className={`${inputClass} font-mono`}
                        maxLength={255}
                        required
                    />
                    <button
                        type="button"
                        onClick={() => setRevealed(!revealed)}
                        className="mt-1 text-sm text-slate-600 underline"
                    >
                        {revealed ? 'Hide' : 'Show'}
                    </button>
                    <button type="button" onClick={generate} className="mt-1 text-sm text-slate-600 underline">
                        Generate
                    </button>
                </div>
                {errors.password && <p className="mt-1 text-sm text-red-600">{errors.password}</p>}
            </div>

            <div>
                <label htmlFor="notes" className="block text-sm font-medium">
                    Notes
                </label>
                <textarea
                    id="notes"
                    rows={4}
                    value={data.notes}
                    onChange={(event) => setData('notes', event.target.value)}
                    className={inputClass}
                    maxLength={5000}
                />
                {errors.notes && <p className="mt-1 text-sm text-red-600">{errors.notes}</p>}
            </div>

            <div className="flex items-center justify-end gap-4">
                <Link href={cancelHref} className="text-sm text-slate-600 underline">
                    Cancel
                </Link>
                <button
                    type="submit"
                    disabled={processing}
                    className="rounded-md bg-slate-900 px-4 py-2 text-white disabled:opacity-50"
                >
                    {submitLabel}
                </button>
            </div>
        </form>
    );
}
