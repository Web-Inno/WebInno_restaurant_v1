@props([
    'action',
    'entityLabel' => 'record',
])

<div
    id="admin-batch-bar"
    class="mb-4 hidden flex-wrap items-center justify-between gap-3 rounded-2xl border border-orange-300/70 bg-orange-50/90 px-4 py-3 shadow-sm backdrop-blur dark:border-orange-500/30 dark:bg-orange-950/40"
>
    <div class="flex items-center gap-2.5 text-sm font-semibold text-stone-800 dark:text-stone-100">
        <span id="admin-batch-count" class="inline-flex h-6 min-w-[1.5rem] items-center justify-center rounded-full bg-orange-500 px-2 text-xs font-bold text-white">0</span>
        <span><span id="admin-batch-label">{{ $entityLabel }}</span> selected</span>
    </div>

    <div class="flex items-center gap-2">
        <button
            type="button"
            id="admin-batch-clear"
            class="admin-btn-neutral h-auto px-3 py-1.5 text-xs"
        >
            Clear
        </button>

        <form id="admin-batch-form" method="POST" action="{{ $action }}">
            @csrf
            @method('DELETE')
            <div id="admin-batch-hidden-inputs"></div>
            <button
                type="submit"
                id="admin-batch-delete-btn"
                class="admin-btn-danger h-auto px-3.5 py-1.5 text-xs"
            >
                Delete Selected
            </button>
        </form>
    </div>
</div>

<script>
    (function () {
        const bar = document.getElementById('admin-batch-bar');
        const countEl = document.getElementById('admin-batch-count');
        const labelEl = document.getElementById('admin-batch-label');
        const clearBtn = document.getElementById('admin-batch-clear');
        const form = document.getElementById('admin-batch-form');
        const hiddenInputs = document.getElementById('admin-batch-hidden-inputs');
        const getSelectAll = () => document.getElementById('admin-batch-select-all');
        const entitySingular = @json($entityLabel);

        if (!bar || !form || !hiddenInputs) return;

        const rowCheckboxes = () => Array.from(document.querySelectorAll('[data-batch-checkbox]:not(:disabled)'));

        const selectedIds = () => {
            const ids = new Set();
            rowCheckboxes().forEach((cb) => {
                if (cb.checked) ids.add(String(cb.value));
            });
            return Array.from(ids);
        };

        const syncPeers = (id, checked) => {
            document.querySelectorAll(`[data-batch-checkbox][value="${CSS.escape(String(id))}"]`).forEach((cb) => {
                if (!cb.disabled) cb.checked = checked;
            });
        };

        const refresh = () => {
            const ids = selectedIds();
            const count = ids.length;
            bar.classList.toggle('hidden', count === 0);
            bar.classList.toggle('flex', count > 0);
            if (countEl) countEl.textContent = String(count);
            if (labelEl) labelEl.textContent = count === 1 ? entitySingular : `${entitySingular}s`;

            const selectAll = getSelectAll();
            if (selectAll) {
                const enabled = rowCheckboxes();
                const allChecked = enabled.length > 0 && enabled.every((cb) => cb.checked);
                const someChecked = enabled.some((cb) => cb.checked);
                selectAll.checked = allChecked;
                selectAll.indeterminate = !allChecked && someChecked;
            }
        };

        document.addEventListener('change', (e) => {
            const target = e.target;
            const selectAll = getSelectAll();
            if (selectAll && target === selectAll) {
                rowCheckboxes().forEach((cb) => {
                    cb.checked = selectAll.checked;
                });
                refresh();
                return;
            }
            if (target?.matches?.('[data-batch-checkbox]')) {
                syncPeers(target.value, target.checked);
                refresh();
            }
        });

        clearBtn?.addEventListener('click', () => {
            rowCheckboxes().forEach((cb) => {
                cb.checked = false;
            });
            refresh();
        });

        form.addEventListener('submit', (e) => {
            const ids = selectedIds();
            if (!ids.length) {
                e.preventDefault();
                return;
            }
            if (!window.confirm(`Delete ${ids.length} selected ${ids.length === 1 ? entitySingular : entitySingular + 's'}? This cannot be undone.`)) {
                e.preventDefault();
                return;
            }
            hiddenInputs.innerHTML = ids
                .map((id) => `<input type="hidden" name="ids[]" value="${String(id).replace(/"/g, '&quot;')}">`)
                .join('');
        });

        refresh();
    })();
</script>
