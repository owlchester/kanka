import axios from 'axios';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const csrfToken = document.head.querySelector('meta[name="csrf-token"]');
if (csrfToken) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfToken.content;
}

import './events';
import './tags';
import './components/select2.js';
import './keyboard';
import './crud';
import './entities';
import './post';
import './keep-alive';
import './quick-creator';
import './animations';
import './clipboard';
import './toast';
import './banner';
import './utility/formError';
import './utility/dialog';
import './share';
import './visibility-picker';

// VueJS elements
import './header';
import './utility/tippy';
import './maintenance';

window.initSortable = () => {
    if (document.querySelector('.sortable-elements')) {
        import('./utility/sortable').then((m) => m.initSortable());
    }
};

const initDynamicModules = () => {
    if (document.querySelector('.field-entity-name')) {
        import('./forms/entity-name').then((m) => m.loadEntityName());
    }
    if (document.querySelector('.gallery-selection')) {
        import('./gallery/selection').then((m) => m.loadGallerySelection());
    }
    if (document.querySelector('.spectrum')) {
        import('./utility/colour-picker').then((m) => m.initColourPicker());
    }
    if (document.querySelector('.form-members')) {
        import('./members').then((m) => m.initFormMembersSelect());
    }
    if (document.querySelector('[data-bulk-action], .bulk-print, input[name="model[]"], #datagrid-select-all, .list-treeview, .table-nested')) {
        import('./datagrids').then((m) => m.initDatagridsLegacy());
    }
    if (document.querySelector('table[data-render="datagrid2"], [data-render="datagrid2-onload"]')) {
        import('./datagrids2').then((m) => m.initDatagrids2());
    }
};

import.meta.glob([
    '../images/**',
]);


/**
 * Whenever a modal or popover is shown, we'll need to re-bind various helpers we have.
 */
window.onEvent(function() {
    // Also re-bind select2 elements on modal show
    window.initForeignSelect();
    window.initTags();
    window.initDialogs();
    window.initTooltips();
    window.ajaxTooltip();
    window.initDropdowns();
    window.initSortable();
    initDynamicModules();
    initAjaxPagination();
    initDynamicDelete();
    initImageRemoval();
    initDismissible();
    initPermBtn();
});

function initAdblocker() {
    let adscript = document.getElementById('ad-client');
    if (!adscript)  return;

    fetch(adscript.src, { method: 'HEAD', mode: 'no-cors' })
        .catch(() => {
            document.getElementById('adblock-plea')?.classList.remove('hidden');
        });
}

/**
 * Save and manage tabs for when refreshing
 * Move this to crud or forms
 */
const manageTabs = () => {
    const tabs = document.querySelectorAll('.nav-tabs li a');
    tabs?.forEach(function (tab) {
        tab.addEventListener('click', function (e) {
            e.preventDefault();
            const parent = tab.closest('.nav-tabs-custom');

            // 1. Deactivate current active elements within this container
            parent.querySelector('.nav-tabs li.active')?.classList.remove('active');
            parent.querySelector('.tab-pane.active')?.classList.remove('active');

            // 2. Activate new elements
            tab.parentElement.classList.add('active');
            const target = document.querySelector(tab.getAttribute('href'));
            target?.classList.add('active');
        });
    });
}

const initImageRemoval = () => {
    document.querySelectorAll('[data-img="delete"]')?.forEach(function (preview) {
        if (preview.dataset.loaded === '1') {
            return;
        }
        preview.dataset.loaded = '1';
        preview.addEventListener('click', function (e) {
            e.preventDefault();
            document.querySelector('input[name=' + preview.dataset.target + ']').value = 1;
            preview.closest('.preview').classList.add('hidden');
        });
    });
};

/**
 * Replace pagination for ajax links
 */
const initAjaxPagination = () => {
    document.querySelectorAll('.pagination-ajax-links a').forEach(function (link) {
        if (link.dataset.loaded === '1') {
            return
        }
        link.dataset.loaded = '1';
        link.addEventListener('click', function (e) {
            e.preventDefault();
            const paginationAjaxBody = document.querySelector('.pagination-ajax-body');
            paginationAjaxBody.querySelector('.modal-loading').classList.remove('hidden');
            paginationAjaxBody.querySelector('.pagination-ajax-content').classList.add('hidden');

            fetch(link.getAttribute('href'))
                .then(response => response.text())
                .then(response => {
                    paginationAjaxBody.parentNode.innerHTML = response;
                    initAjaxPagination();
                    window.triggerEvent();
                });
        });
    });
};

/**
 * Popover delete confirmation with button, rather than a modal. Used for displaying a confirmation
 * in a modal.
 */
const initDynamicDelete = () => {
    document.querySelectorAll('[data-toggle="confirm-delete"]')?.forEach(function (ele) {
        if (ele.dataset.loaded === '1') {
            return;
        }
        ele.dataset.loaded = '1';
        ele.addEventListener('click', function (e) {
            e.preventDefault();
            if (ele.dataset.confirming === '1') {
                // ... existing submission logic ...
                ele.classList.add('loading');
                ele.innerHTML = '';
                const target = document.querySelector(ele.dataset.target);
                if (!target) {
                    console.error('Unknown target', target);
                } else {
                    target.requestSubmit();
                }

                return;
            }

            // Save original text to restore it later
            const originalText = ele.innerHTML;

            ele.dataset.confirming = '1';
            ele.querySelector('span').classList.add('md:inline');
            ele.querySelector('span').innerHTML = ele.dataset.confirm;

            // Reset if user clicks away (loses focus)
            ele.addEventListener('blur', function() {
                ele.dataset.confirming = '0';
                ele.innerHTML = originalText;
            }, { once: true });
        });

    });
    document.querySelectorAll('a[data-toggle="delete-form"]')?.forEach(function (ele) {
        if (ele.dataset.loaded === '1') {
            return;
        }
        ele.dataset.loaded = '1';
        ele.addEventListener('click', function (e) {
            e.preventDefault();

            const target = document.querySelector(ele.dataset.target);
            target.requestSubmit();
        });
    });
};


const initDismissible = () => {
    const elements = document.querySelectorAll('[data-dismisses]');
    elements.forEach(el => {
        if (el.dataset.loaded === '1') {
            return;
        }
        el.dataset.loaded = '1';
        el.addEventListener('click', function (e) {
            e.preventDefault();
            let target = document.querySelector(this.dataset.dismisses);
            target.classList.remove('opacity-100');
            target.classList.add('opacity-0');

            target.addEventListener('transitionend', () => {
                target.remove();
            }, { once: true });
        });
    });
};

const initPermBtn = () => {
    const btn = document.querySelector('.btn-manage-perm');
    if (!btn || btn.dataset.loaded === '1') {
        return;
    }
    btn.dataset.loaded = '1';
    btn.addEventListener('click', function (e) {
        e.preventDefault();
        window.closeDialog('primary-dialog');
        let permTarget = btn.dataset.target;
        document.querySelector(permTarget).click();
    });
};


window.initForeignSelect();
window.initDialogs();
window.initSortable();
initDynamicModules();

manageTabs();

initAjaxPagination();
initDynamicDelete();
initImageRemoval();
initDismissible();
initAdblocker();
