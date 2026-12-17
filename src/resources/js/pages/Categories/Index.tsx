import { Head, Link, router, usePage } from '@inertiajs/react';
import type { Paginated } from '@/types/pagination';

type Category = {
    id: number;
    name: string;
};

type CategoriesIndexProps = {
    categories: Paginated<Category>;
};

export default function CategoriesIndex({ categories }: CategoriesIndexProps) {
    const { status } = usePage().props;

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

            {categories.data.length === 0 ? (
                <p className="mt-4 text-slate-600">No categories yet.</p>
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

                    <nav className="mt-4 flex items-center justify-between text-sm text-slate-600">
                        <p>
                            Showing {categories.from}–{categories.to} of {categories.total}
                        </p>

                        <div className="flex gap-2">
                            <PageLink href={categories.prev_page_url}>Previous</PageLink>
                            <span className="px-2 py-1">
                                  Page {categories.current_page} of {categories.last_page}
                              </span>
                            <PageLink href={categories.next_page_url}>Next</PageLink>
                        </div>
                    </nav>
                </>
            )}
        </>
    );
}

function PageLink({ href, children }: { href: string | null; children: string }) {
    if (href === null) {
        return <span className="rounded-md px-3 py-1 text-slate-400">{children}</span>;
    }

    return (
        <Link href={href} preserveScroll className="rounded-md bg-white px-3 py-1 shadow-sm hover:bg-slate-50">
            {children}
        </Link>
    );
}
