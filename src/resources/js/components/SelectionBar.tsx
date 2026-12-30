import { useEffect, useRef } from 'react';
import type { Selection } from '@/hooks/useSelection';

type SelectionBarProps = {
    selection: Selection;
    /** What the list holds, in the plural: "secrets", "categories". */
    items: string;
    onDelete: (ids: number[]) => void;
};

/**
 * Above a list: "Select multiple" shows the checkboxes of the list; then
 * every item of the page can be selected at once and the selected ones
 * deleted together.
 */
export default function SelectionBar({ selection, items, onDelete }: SelectionBarProps) {
    const selectAll = useRef<HTMLInputElement>(null);
    const count = selection.selectedIds.length;

    // "Some selected" has no HTML attribute, only this property.
    useEffect(() => {
        if (selectAll.current) {
            selectAll.current.indeterminate = count > 0 && !selection.allSelected;
        }
    }, [count, selection.allSelected]);

    return (
        <div className="mt-4 flex min-h-9 flex-wrap items-center gap-x-6 gap-y-2 text-sm">
            <label className="flex items-center gap-2">
                <input
                    type="checkbox"
                    checked={selection.enabled}
                    onChange={(event) => selection.setEnabled(event.target.checked)}
                />
                Select multiple
            </label>

            {selection.enabled && (
                <>
                    <label className="flex items-center gap-2">
                        <input
                            ref={selectAll}
                            type="checkbox"
                            checked={selection.allSelected}
                            onChange={selection.toggleAll}
                        />
                        Select all on this page
                    </label>
                    <button
                        type="button"
                        disabled={count === 0}
                        onClick={() => onDelete(selection.selectedIds)}
                        className="rounded-md bg-red-600 px-3 py-1.5 text-white disabled:opacity-40"
                    >
                        Delete selected ({count})
                    </button>
                    <span className="sr-only" aria-live="polite">
                        {count} {items} selected
                    </span>
                </>
            )}
        </div>
    );
}
