import { Head, useForm } from '@inertiajs/react';
import SecretForm from '@/components/SecretForm';
import type { SecretFormData } from '@/components/SecretForm';

type SecretsCreateProps = {
    categories: { id: number; name: string }[];
    /** Set when opened from a category on the categories page. */
    selectedCategoryId: number | null;
};

export default function SecretsCreate({ categories, selectedCategoryId }: SecretsCreateProps) {
    const { data, setData, post, processing, errors } = useForm<SecretFormData>({
        title: '',
        username: '',
        password: '',
        notes: '',
        category_id: selectedCategoryId === null ? '' : String(selectedCategoryId),
    });

    return (
        <>
            <Head title="New secret" />

            <div className="mx-auto max-w-xl rounded-xl bg-white p-8 shadow-sm">
                <h1 className="text-2xl font-semibold">New secret</h1>

                <SecretForm
                    data={data}
                    setData={setData}
                    errors={errors}
                    processing={processing}
                    categories={categories}
                    submitLabel="Create"
                    cancelHref={selectedCategoryId === null ? '/secrets' : '/categories'}
                    onSubmit={() => post('/secrets')}
                />
            </div>
        </>
    );
}
