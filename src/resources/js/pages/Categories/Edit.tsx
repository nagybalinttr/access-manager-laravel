import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

type CategoriesEditProps = {
    category: {
        id: number;
        name: string;
    };
};

export default function CategoriesEdit({ category }: CategoriesEditProps) {
    const { data, setData, put, processing, errors } = useForm({
        name: category.name,
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        put(`/categories/${category.id}`);
    }

    return (
        <>
            <Head title="Edit category" />

            <div className="mx-auto max-w-md rounded-xl bg-white p-8 shadow-sm">
                <h1 className="text-2xl font-semibold">Edit category</h1>

                <form onSubmit={submit} className="mt-6 space-y-4">
                    <div>
                        <label htmlFor="name" className="block text-sm font-medium">
                            Name
                        </label>
                        <input
                            id="name"
                            type="text"
                            value={data.name}
                            onChange={(event) => setData('name', event.target.value)}
                            className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                            maxLength={150}
                            required
                            autoFocus
                        />
                        {errors.name && <p className="mt-1 text-sm text-red-600">{errors.name}</p>}
                    </div>

                    <div className="flex items-center justify-end gap-4">
                        <Link href="/categories" className="text-sm text-slate-600 underline">
                            Cancel
                        </Link>
                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-md bg-slate-900 px-4 py-2 text-white disabled:opacity-50"
                        >
                            Save
                        </button>
                    </div>
                </form>
            </div>
        </>
    );
}
