import { useState } from 'react';

export type Selection = {
    /** Whether the list shows its checkboxes. */
    enabled: boolean;
    setEnabled: (enabled: boolean) => void;
    /** The selected ids among the visible ones. */
    selectedIds: number[];
    isSelected: (id: number) => boolean;
    toggle: (id: number) => void;
    allSelected: boolean;
    toggleAll: () => void;
};

/**
 * Selecting several items of the current list page. Only the visible ids
 * count: after paging or filtering, items of the previous page are no longer
 * selected.
 */
export function useSelection(visibleIds: number[]): Selection {
    const [enabled, setEnabledState] = useState(false);
    const [selected, setSelected] = useState<ReadonlySet<number>>(new Set());

    const selectedIds = visibleIds.filter((id) => selected.has(id));
    const allSelected = visibleIds.length > 0 && selectedIds.length === visibleIds.length;

    function setEnabled(value: boolean) {
        setEnabledState(value);
        setSelected(new Set());
    }

    function toggle(id: number) {
        const next = new Set(selected);

        if (next.has(id)) {
            next.delete(id);
        } else {
            next.add(id);
        }

        setSelected(next);
    }

    function toggleAll() {
        setSelected(allSelected ? new Set() : new Set(visibleIds));
    }

    return {
        enabled,
        setEnabled,
        selectedIds,
        isSelected: (id) => selected.has(id),
        toggle,
        allSelected,
        toggleAll,
    };
}
