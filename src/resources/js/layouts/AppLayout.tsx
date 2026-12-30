import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import SessionTimer from '@/components/SessionTimer';

type AppLayoutProps = {
    children: ReactNode;
};

export default function AppLayout({ children }: AppLayoutProps) {
    const { appName, auth, sessionLifetime } = usePage().props;

    return (
        <div className="min-h-screen bg-slate-50 text-slate-900">
            <header className="border-b border-slate-200 bg-white">
                <div className="mx-auto flex h-16 max-w-6xl items-center justify-between px-4">
                    <Link href={auth.user ? '/categories' : '/'} className="text-lg font-semibold">
                        {appName}
                    </Link>

                    <nav className="flex items-center gap-6 text-sm text-slate-600">
                        {auth.user ? (
                            <>
                                {sessionLifetime !== null && <SessionTimer lifetime={sessionLifetime} />}
                                <Link href="/secrets" className="hover:text-slate-900">
                                    Secrets
                                </Link>
                                <Link href="/categories" className="hover:text-slate-900">
                                    Categories
                                </Link>
                                <Link href="/profile" className="hover:text-slate-900">
                                    {auth.user.name}
                                </Link>
                                <Link
                                    href="/logout"
                                    method="post"
                                    as="button"
                                    className="hover:text-slate-900"
                                >
                                    Log out
                                </Link>
                            </>
                        ) : (
                            <>
                                <Link href="/login" className="hover:text-slate-900">
                                    Log in
                                </Link>
                                <Link href="/register" className="hover:text-slate-900">
                                    Register
                                </Link>
                            </>
                        )}
                    </nav>
                </div>
            </header>

            <main className="mx-auto max-w-6xl px-4 py-8">{children}</main>
        </div>
    );
}
