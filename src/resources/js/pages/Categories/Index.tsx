import { Head, Link } from '@inertiajs/react';
import type { Paginated } from '@/types/pagination';

type Category = {
    id: number;
    name: string;
};

type CategoriesIndexProps = {
    categories: Paginated<Category>;
};

export default function CategoriesIndex({ categories }: CategoriesIndexProps) {
    return (
        <>
            <Head title="Categories" />

            <h1 className="text-2xl font-semibold">Categories</h1>

            {categories.data.length === 0 ? (
                <p className="mt-4 text-slate-600">No categories yet.</p>
            ) : (
                <>
                    <ul className="mt-4 divide-y divide-slate-200 rounded-xl bg-white shadow-sm">
                        {categories.data.map((category) => (
                            <li key={category.id} className="px-4 py-3">
                                {category.name}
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
