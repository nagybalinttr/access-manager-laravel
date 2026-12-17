import { Link } from '@inertiajs/react';
import type { Paginated } from '@/types/pagination';

type PaginationProps = {
    page: Paginated<unknown>;
};

export default function Pagination({ page }: PaginationProps) {
    return (
        <nav className="mt-4 flex items-center justify-between text-sm text-slate-600">
            <p>
                Showing {page.from}–{page.to} of {page.total}
            </p>

            <div className="flex gap-2">
                <PageLink href={page.prev_page_url}>Previous</PageLink>
                <span className="px-2 py-1">
                    Page {page.current_page} of {page.last_page}
                </span>
                <PageLink href={page.next_page_url}>Next</PageLink>
            </div>
        </nav>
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
