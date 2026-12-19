import { Head, Link, usePage } from '@inertiajs/react';

type ErrorProps = {
    status: 403 | 404 | 500 | 503;
};

const messages: Record<ErrorProps['status'], { title: string; description: string }> = {
    403: {
        title: 'Access denied',
        description: 'You do not have access to this page.',
    },
    404: {
        title: 'Page not found',
        description: 'The page you are looking for does not exist.',
    },
    500: {
        title: 'Something went wrong',
        description: 'An error occurred on our side. Please try again later.',
    },
    503: {
        title: 'Under maintenance',
        description: 'The application is being updated. Please try again in a few minutes.',
    },
};

export default function Error({ status }: ErrorProps) {
    const { auth } = usePage().props;
    const { title, description } = messages[status];

    return (
        <>
            <Head title={title} />

            <div className="mx-auto max-w-xl rounded-xl bg-white p-8 text-center shadow-sm">
                <p className="text-sm font-semibold text-slate-500">{status}</p>
                <h1 className="mt-2 text-2xl font-semibold">{title}</h1>
                <p className="mt-2 text-slate-600">{description}</p>

                <Link
                    href={auth.user ? '/secrets' : '/'}
                    className="mt-6 inline-block rounded-md bg-slate-900 px-4 py-2 text-sm text-white"
                >
                    {auth.user ? 'Back to secrets' : 'Go to the home page'}
                </Link>
            </div>
        </>
    );
}
