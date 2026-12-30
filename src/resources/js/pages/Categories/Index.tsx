import { Head, Link, router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import CopyButton from '@/components/CopyButton';
import Pagination from '@/components/Pagination';
import SelectionBar from '@/components/SelectionBar';
import { fetchJson, SessionExpiredError } from '@/lib/fetchJson';
import { useSelection } from '@/hooks/useSelection';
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

type Secret = {
    id: number;
    title: string;
    username: string | null;
    password: string;
    notes: string | null;
};

type Counts = {
    categories: Record<string, number>;
    none: number;
};

/** The open group: a category id, or 'none' for the secrets without a category. */
type GroupKey = number | 'none';

type Loaded =
    | { state: 'loading' }
    | { state: 'loaded'; secrets: Secret[] }
    | { state: 'failed'; message: string };

function secretsUrl(group: GroupKey): string {
    return group === 'none' ? '/secret-groups/without-category' : `/categories/${group}/secrets`;
}

/**
 * The categories, each opening to its secrets with every field, as in the
 * legacy app. Only one is open at a time; its secrets are loaded with a
 * separate request when it opens, and dropped when it closes (D15), so
 * passwords never enter the page props or the browser history.
 */
export default function CategoriesIndex({ categories, filters }: CategoriesIndexProps) {
    const { status, errors } = usePage().props;
    const [search, setSearch] = useState(filters.search);
    const [counts, setCounts] = useState<Counts | null>(null);
    const [open, setOpen] = useState<GroupKey | null>(null);
    const [loaded, setLoaded] = useState<Loaded>({ state: 'loading' });
    const request = useRef<AbortController | null>(null);
    const selection = useSelection(categories.data.map((category) => category.id));

    const handleError = useCallback((error: unknown): string => {
        if (error instanceof SessionExpiredError) {
            // The login page; afterwards Laravel returns here.
            router.clearHistory();
            window.location.reload();

            return 'Your session has expired. Redirecting to the login page…';
        }

        return error instanceof Error ? error.message : 'Loading failed.';
    }, []);

    const loadSecrets = useCallback(
        (group: GroupKey) => {
            request.current?.abort();
            const controller = new AbortController();
            request.current = controller;
            setLoaded({ state: 'loading' });

            fetchJson<{ secrets: Secret[] }>(secretsUrl(group), controller.signal)
                .then(({ secrets }) => setLoaded({ state: 'loaded', secrets }))
                .catch((error: unknown) => {
                    if (!controller.signal.aborted) {
                        setLoaded({ state: 'failed', message: handleError(error) });
                    }
                });
        },
        [handleError],
    );

    // The badges. Loaded again after every successful visit of this page
    // (search, pagination, a deleted secret or category): a deleted secret
    // does not change the `categories` prop, so the prop cannot be the
    // trigger.
    useEffect(() => {
        let controller = new AbortController();

        const loadCounts = () => {
            controller.abort();
            controller = new AbortController();
            const { signal } = controller;

            fetchJson<Counts>('/secret-groups/counts', signal)
                .then(setCounts)
                .catch((error: unknown) => {
                    if (!signal.aborted) {
                        handleError(error);
                    }
                });
        };

        loadCounts();
        const removeListener = router.on('success', loadCounts);

        return () => {
            removeListener();
            controller.abort();
        };
    }, [handleError]);

    // Leaving the page or closing the group drops the secrets.
    useEffect(() => () => request.current?.abort(), []);

    function toggle(group: GroupKey) {
        if (open === group) {
            request.current?.abort();
            setOpen(null);
            setLoaded({ state: 'loading' });

            return;
        }

        setOpen(group);
        loadSecrets(group);
    }

    function submitSearch(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        setOpen(null);

        router.get('/categories', search === '' ? {} : { search }, { preserveState: true });
    }

    function destroyCategory(category: Category) {
        if (!confirm(`Delete the category "${category.name}"? Its secrets are kept without a category.`)) {
            return;
        }

        setOpen(null);
        router.delete(`/categories/${category.id}`, { preserveScroll: true });
    }

    function destroySelected(ids: number[]) {
        const what = ids.length === 1 ? '1 category' : `${ids.length} categories`;
        if (!confirm(`Delete ${what}? Their secrets are kept without a category.`)) {
            return;
        }

        setOpen(null);
        router.delete('/categories', {
            data: filters.search === '' ? { ids } : { ids, search: filters.search },
            preserveScroll: true,
        });
    }

    function destroySecret(secret: Secret, group: GroupKey) {
        if (!confirm(`Delete the secret "${secret.title}"?`)) {
            return;
        }

        // Back to this page afterwards, with the group still open.
        const query = new URLSearchParams({ from: 'categories' });
        if (categories.current_page > 1) {
            query.set('page', String(categories.current_page));
        }
        if (filters.search !== '') {
            query.set('search', filters.search);
        }

        router.delete(`/secrets/${secret.id}?${query.toString()}`, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => loadSecrets(group),
        });
    }

    const showWithoutCategory = categories.current_page === 1 && filters.search === '' && (counts?.none ?? 0) > 0;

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
            {errors.ids && <p className="mt-4 text-sm text-red-600">The selected categories could not be deleted.</p>}

            {categories.data.length === 0 && !showWithoutCategory ? (
                <p className="mt-4 text-slate-600">
                    {filters.search === '' ? 'No categories yet.' : `No categories match "${filters.search}".`}
                </p>
            ) : (
                <>
                    {categories.data.length > 0 && (
                        <SelectionBar selection={selection} items="categories" onDelete={destroySelected} />
                    )}

                    <ul className="mt-2 divide-y divide-slate-200 rounded-xl bg-white shadow-sm">
                        {categories.data.map((category) => (
                            <Group
                                key={category.id}
                                name={category.name}
                                count={counts?.categories[category.id] ?? (counts === null ? null : 0)}
                                isOpen={open === category.id}
                                onToggle={() => toggle(category.id)}
                                loaded={loaded}
                                onDeleteSecret={(secret) => destroySecret(secret, category.id)}
                                selected={selection.enabled ? selection.isSelected(category.id) : undefined}
                                onSelect={() => selection.toggle(category.id)}
                                actions={
                                    <>
                                        <Link
                                            href={`/secrets/create?category=${category.id}`}
                                            className="text-slate-600 underline"
                                        >
                                            Add secret
                                        </Link>
                                        <Link
                                            href={`/categories/${category.id}/edit`}
                                            className="text-slate-600 underline"
                                        >
                                            Edit
                                        </Link>
                                        <button
                                            type="button"
                                            onClick={() => destroyCategory(category)}
                                            className="text-red-600 underline"
                                        >
                                            Delete
                                        </button>
                                    </>
                                }
                            />
                        ))}
                        {showWithoutCategory && (
                            <Group
                                name="Without category"
                                muted
                                count={counts?.none ?? null}
                                isOpen={open === 'none'}
                                onToggle={() => toggle('none')}
                                loaded={loaded}
                                onDeleteSecret={(secret) => destroySecret(secret, 'none')}
                                actions={
                                    <Link href="/secrets/create" className="text-slate-600 underline">
                                        Add secret
                                    </Link>
                                }
                            />
                        )}
                    </ul>

                    <Pagination page={categories} />
                </>
            )}
        </>
    );
}

type GroupProps = {
    name: string;
    muted?: boolean;
    count: number | null;
    isOpen: boolean;
    onToggle: () => void;
    loaded: Loaded;
    onDeleteSecret: (secret: Secret) => void;
    actions: ReactNode;
    /** Set while selecting several categories; undefined: no checkbox. */
    selected?: boolean;
    onSelect?: () => void;
};

function Group({
    name,
    muted = false,
    count,
    isOpen,
    onToggle,
    loaded,
    onDeleteSecret,
    actions,
    selected,
    onSelect,
}: GroupProps) {
    return (
        <li>
            <div className="flex items-center justify-between gap-4 px-4 py-3">
                {selected !== undefined && (
                    <input type="checkbox" aria-label={`Select ${name}`} checked={selected} onChange={onSelect} />
                )}
                <button
                    type="button"
                    onClick={onToggle}
                    aria-expanded={isOpen}
                    className="flex flex-1 items-center gap-2 text-left"
                >
                    <span aria-hidden="true" className="w-3 text-slate-400">
                        {isOpen ? '▾' : '▸'}
                    </span>
                    <span className={muted ? 'italic text-slate-600' : ''}>{name}</span>
                    {count !== null && (
                        <span className="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600 tabular-nums">
                            {count}
                        </span>
                    )}
                </button>
                <span className="flex gap-4 text-sm">{actions}</span>
            </div>

            {isOpen && (
                <div className="border-t border-slate-100 bg-slate-50 px-4 py-3">
                    {loaded.state === 'loading' && <p className="text-sm text-slate-500">Loading…</p>}
                    {loaded.state === 'failed' && <p className="text-sm text-red-600">{loaded.message}</p>}
                    {loaded.state === 'loaded' &&
                        (loaded.secrets.length === 0 ? (
                            <p className="text-sm text-slate-600">No secrets in this category yet.</p>
                        ) : (
                            <ul className="space-y-3">
                                {loaded.secrets.map((secret) => (
                                    <SecretCard key={secret.id} secret={secret} onDelete={() => onDeleteSecret(secret)} />
                                ))}
                            </ul>
                        ))}
                </div>
            )}
        </li>
    );
}

function SecretCard({ secret, onDelete }: { secret: Secret; onDelete: () => void }) {
    const [revealed, setRevealed] = useState(false);

    return (
        <li className="rounded-lg bg-white p-4 shadow-sm">
            <div className="flex items-start justify-between gap-4">
                <Link href={`/secrets/${secret.id}`} className="font-medium hover:underline">
                    {secret.title}
                </Link>
                <span className="flex gap-4 text-sm">
                    <Link href={`/secrets/${secret.id}/edit`} className="text-slate-600 underline">
                        Edit
                    </Link>
                    <button type="button" onClick={onDelete} className="text-red-600 underline">
                        Delete
                    </button>
                </span>
            </div>

            <dl className="mt-2 grid grid-cols-[8rem_1fr] gap-x-4 gap-y-1 text-sm">
                {secret.username && (
                    <>
                        <dt className="text-slate-500">Username</dt>
                        <dd className="flex flex-wrap items-center gap-4">
                            <span className="font-mono break-all">{secret.username}</span>
                            <CopyButton value={secret.username} />
                        </dd>
                    </>
                )}

                <dt className="text-slate-500">Password</dt>
                <dd className="flex flex-wrap items-center gap-4">
                    {secret.password === '' ? (
                        <span className="text-slate-400 italic">empty</span>
                    ) : (
                        <>
                            <span className="font-mono break-all">{revealed ? secret.password : '••••••••••••'}</span>
                            <button
                                type="button"
                                onClick={() => setRevealed(!revealed)}
                                className="text-slate-600 underline"
                            >
                                {revealed ? 'Hide' : 'Show'}
                            </button>
                            <CopyButton value={secret.password} />
                        </>
                    )}
                </dd>

                {secret.notes && (
                    <>
                        <dt className="text-slate-500">Notes</dt>
                        <dd className="whitespace-pre-line break-words">{secret.notes}</dd>
                    </>
                )}
            </dl>
        </li>
    );
}
