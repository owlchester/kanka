import Sortable from 'sortablejs';

export function initSortable() {
    const dragndropArea = document.querySelectorAll('.sortable-elements');
    if (dragndropArea.length === 0) {
        return;
    }
    dragndropArea.forEach((el) => {
        if (el.dataset.sortableInit === '1') {
            return;
        }
        el.dataset.sortableInit = '1';

        const options = {};

        // Handle?
        const handle = el.dataset.handle;
        if (handle) {
            options.handle = handle;
        }

        Sortable.create(el, options);
    });
}

