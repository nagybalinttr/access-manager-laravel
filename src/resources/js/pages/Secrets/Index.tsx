import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import Pagination from '@/components/Pagination';
import SelectionBar from '@/components/SelectionBar';
import { useSelection } from '@/hooks/useSelection';
import type { Paginated } from '@/types/pagination';

type Category = {
    id: number;
    name: string;
};

type SecretListItem = {
    id: number;
    title: string;
    username: string | null;
    category: Category | null;
};

type SecretsIndexProps = {
    secrets: Paginated<SecretListItem>;
    categories: Category[];
    filters: {
        search: string;
        category: string;
    };
};

export default function SecretsIndex({ secrets, categories, filters }: SecretsIndexProps) {
    const { status, errors } = usePage().props;
    const [search, setSearch] = useState(filters.search);
    const [category, setCategory] = useState(filters.category);
    const filtered = filters.search !== '' || filters.category !== '';
    const selection = useSelection(secrets.data.map((secret) => secret.id));

    function destroySelected(ids: number[]) {
        if (!confirm(`Delete ${ids.length} ${ids.length === 1 ? 'secret' : 'secrets'}?`)) {
            return;
        }

        // Back to the list with the same filters.
        const data: { ids: number[]; search?: string; category?: string } = { ids };
        if (filters.search !== '') {
            data.search = filters.search;
        }
        if (filters.category !== '') {
            data.category = filters.category;
        }

        router.delete('/secrets', { data, preserveScroll: true });
    }

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        const query: Record<string, string> = {};

        if (search !== '') {
            query.search = search;
        }

        if (category !== '') {
            query.category = category;
        }

        router.get('/secrets', query, { preserveState: true });
    }

    return (
        <>
            <Head title="Secrets" />

            <div className="flex items-center justify-between">
                <h1 className="text-2xl font-semibold">Secrets</h1>
                <Link href="/secrets/create" className="rounded-md bg-slate-900 px-4 py-2 text-sm text-white">
                    New secret
                </Link>
            </div>

            {status && <p className="mt-4 rounded-md bg-green-50 p-3 text-sm text-green-800">{status}</p>}

            <form onSubmit={submit} className="mt-4 flex gap-2">
                <input
                    type="search"
                    aria-label="Search secrets"
                    placeholder="Search by title"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    className="w-full rounded-md border border-slate-300 px-3 py-2"
                    maxLength={255}
                />
                <select
                    aria-label="Category"
                    value={category}
                    onChange={(event) => setCategory(event.target.value)}
                    className="rounded-md border border-slate-300 bg-white px-3 py-2"
                >
                    <option value="">All categories</option>
                    <option value="none">Without category</option>
                    {categories.map((option) => (
                        <option key={option.id} value={option.id}>
                            {option.name}
                        </option>
                    ))}
                </select>
                <button type="submit" className="rounded-md bg-white px-4 py-2 shadow-sm hover:bg-slate-50">
                    Filter
                </button>
                {filtered && (
                    <Link href="/secrets" className="self-center text-sm text-slate-600 underline">
                        Clear
                    </Link>
                )}
            </form>
            {errors.search && <p className="mt-1 text-sm text-red-600">{errors.search}</p>}
            {errors.category && <p className="mt-1 text-sm text-red-600">{errors.category}</p>}
            {errors.ids && <p className="mt-4 text-sm text-red-600">The selected secrets could not be deleted.</p>}

            {secrets.data.length === 0 ? (
                <p className="mt-4 text-slate-600">{filtered ? 'No secrets match the filter.' : 'No secrets yet.'}</p>
            ) : (
                <>
                    <SelectionBar selection={selection} items="secrets" onDelete={destroySelected} />

                    <ul className="mt-2 divide-y divide-slate-200 rounded-xl bg-white shadow-sm">
                        {secrets.data.map((secret) => {
                            const content = (
                                <>
                                    <span>
                                        <span className="font-medium">{secret.title}</span>
                                        {secret.username && (
                                            <span className="ml-2 text-sm text-slate-500">{secret.username}</span>
                                        )}
                                    </span>
                                    {secret.category && (
                                        <span className="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">
                                            {secret.category.name}
                                        </span>
                                    )}
                                </>
                            );

                            return (
                                <li key={secret.id}>
                                    {selection.enabled ? (
                                        // Selecting: a click selects the row instead of opening it.
                                        <label className="flex cursor-pointer items-center gap-3 px-4 py-3 hover:bg-slate-50">
                                            <input
                                                type="checkbox"
                                                checked={selection.isSelected(secret.id)}
                                                onChange={() => selection.toggle(secret.id)}
                                            />
                                            <span className="flex flex-1 items-center justify-between">{content}</span>
                                        </label>
                                    ) : (
                                        <Link
                                            href={`/secrets/${secret.id}`}
                                            className="flex items-center justify-between px-4 py-3 hover:bg-slate-50"
                                        >
                                            {content}
                                        </Link>
                                    )}
                                </li>
                            );
                        })}
                    </ul>

                    <Pagination page={secrets} />
                </>
            )}
        </>
    );
}
