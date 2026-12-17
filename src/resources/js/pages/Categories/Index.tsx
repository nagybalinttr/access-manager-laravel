import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import Pagination from '@/components/Pagination';
import type { Paginated } from '@/types/pagination';

type Category = {
    id: number;
    name: string;
};

type CategoriesIndexProps = {
    categories: Paginated<Category>;
    filters: {
        search: string;
    };
};

export default function CategoriesIndex({ categories, filters }: CategoriesIndexProps) {
    const { status, errors } = usePage().props;
    const [search, setSearch] = useState(filters.search);

    function submitSearch(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        router.get('/categories', search === '' ? {} : { search }, { preserveState: true });
    }

    function destroy(category: Category) {
        if (!confirm(`Delete the category "${category.name}"?`)) {
            return;
        }

        router.delete(`/categories/${category.id}`, { preserveScroll: true });
    }

    return (
        <>
            <Head title="Categories" />

            <div className="flex items-center justify-between">
                <h1 className="text-2xl font-semibold">Categories</h1>
                <Link href="/categories/create" className="rounded-md bg-slate-900 px-4 py-2 text-sm text-white">
                    New category
                </Link>
            </div>

            {status && <p className="mt-4 rounded-md bg-green-50 p-3 text-sm text-green-800">{status}</p>}

            <form onSubmit={submitSearch} className="mt-4 flex gap-2">
                <input
                    type="search"
                    aria-label="Search categories"
                    placeholder="Search categories"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    className="w-full rounded-md border border-slate-300 px-3 py-2"
                    maxLength={150}
                />
                <button type="submit" className="rounded-md bg-white px-4 py-2 shadow-sm hover:bg-slate-50">
                    Search
                </button>
                {filters.search !== '' && (
                    <Link href="/categories" className="self-center text-sm text-slate-600 underline">
                        Clear
                    </Link>
                )}
            </form>
            {errors.search && <p className="mt-1 text-sm text-red-600">{errors.search}</p>}

            {categories.data.length === 0 ? (
                <p className="mt-4 text-slate-600">
                    {filters.search === '' ? 'No categories yet.' : `No categories match "${filters.search}".`}
                </p>
            ) : (
                <>
                    <ul className="mt-4 divide-y divide-slate-200 rounded-xl bg-white shadow-sm">
                        {categories.data.map((category) => (
                            <li key={category.id} className="flex items-center justify-between px-4 py-3">
                                <span>{category.name}</span>
                                <span className="flex gap-4 text-sm">
                                    <Link href={`/categories/${category.id}/edit`} className="text-slate-600 underline">
                                        Edit
                                    </Link>
                                    <button
                                        type="button"
                                        onClick={() => destroy(category)}
                                        className="text-red-600 underline"
                                    >
                                        Delete
                                    </button>
                                </span>
                            </li>
                        ))}
                    </ul>

                    <Pagination page={categories} />
                </>
            )}
        </>
    );
}
