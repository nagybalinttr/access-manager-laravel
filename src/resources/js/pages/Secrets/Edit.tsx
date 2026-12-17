import { Head, useForm } from '@inertiajs/react';
import SecretForm from '@/components/SecretForm';
import type { SecretFormData } from '@/components/SecretForm';

type SecretsEditProps = {
    secret: {
        id: number;
        title: string;
        username: string | null;
        password: string;
        notes: string | null;
        category: { id: number; name: string } | null;
    };
    categories: { id: number; name: string }[];
};

export default function SecretsEdit({ secret, categories }: SecretsEditProps) {
    const { data, setData, put, processing, errors } = useForm<SecretFormData>({
        title: secret.title,
        username: secret.username ?? '',
        password: secret.password,
        notes: secret.notes ?? '',
        category_id: secret.category ? String(secret.category.id) : '',
    });

    return (
        <>
            <Head title="Edit secret" />

            <div className="mx-auto max-w-xl rounded-xl bg-white p-8 shadow-sm">
                <h1 className="text-2xl font-semibold">Edit secret</h1>

                <SecretForm
                    data={data}
                    setData={setData}
                    errors={errors}
                    processing={processing}
                    categories={categories}
                    submitLabel="Save"
                    cancelHref={`/secrets/${secret.id}`}
                    onSubmit={() => put(`/secrets/${secret.id}`)}
                />
            </div>
        </>
    );
}
