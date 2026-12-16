import { Head } from '@inertiajs/react';

type Category = {
    id: number;
    name: string;
};

type CategoriesIndexProps = {
    categories: Category[];
};

export default function CategoriesIndex({ categories }: CategoriesIndexProps) {
    return (
        <>
            <Head title="Categories" />

            <h1 className="text-2xl font-semibold">Categories</h1>

            {categories.length === 0 ? (
                <p className="mt-4 text-slate-600">No categories yet.</p>
            ) : (
                <ul className="mt-4 divide-y divide-slate-200 rounded-xl bg-white shadow-sm">
                    {categories.map((category) => (
                        <li key={category.id} className="px-4 py-3">
                            {category.name}
                        </li>
                    ))}
                </ul>
            )}
        </>
    );
}
