import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

type AppLayoutProps = {
    children: ReactNode;
};

export default function AppLayout({ children }: AppLayoutProps) {
    const { appName } = usePage().props;

    return (
        <div className="min-h-screen bg-slate-50 text-slate-900">
            <header className="border-b border-slate-200 bg-white">
                <div className="mx-auto flex h-16 max-w-6xl items-center justify-between px-4">
                    <Link href="/" className="text-lg font-semibold">
                        {appName}
                    </Link>

                    <nav className="flex gap-6 text-sm text-slate-600">
                        <Link href="/" className="hover:text-slate-900">
                            Home
                        </Link>
                        <Link href="/categories" className="hover:text-slate-900">
                            Categories
                        </Link>
                    </nav>
                </div>
            </header>

            <main className="mx-auto max-w-6xl px-4 py-8">{children}</main>
        </div>
    );
}
