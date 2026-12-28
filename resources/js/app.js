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
import './calendar';
import './forms/calendar-date';
import { initRelationForms } from './forms/relation';
import './keep-alive';
import './quick-creator';
import './datagrids';
import './datagrids2';
import './animations';
import './bookmarks';
import './webhooks';
import './members';
import './campaign';
import './clipboard';
import './toast';
import './banner';
import './timelines';
import './utility/sortable';
import './utility/formError';
import './utility/dialog';
import './utility/colour-picker';
import './share';
import { initSpoilers } from './spoiler';
import './visibility-picker';

if (document.getElementById('sidebar-v2-editor')) {
    import('./campaigns/sidebar');
}

// VueJS elements
import './header';
import './gallery/selection';
import './forms/entity-name';
import './forms/colour-picker';
import './forms/category-statuses';
import './utility/tippy';
import './maintenance';

import.meta.glob([
    '../images/**',
]);


/**
 * Whenever a modal or popover is shown, we'll need to re-bind various helpers we have.
 */
window.onEvent(function() {
    // Also re-bind select2 elements on modal show
    window.initForeignSelect();
    manageTabs();
    initRelationForms();
    window.initTags();
    window.initDialogs();
    window.initTooltips();
    window.ajaxTooltip();
    window.initDropdowns();
    window.initSortable();
    initAjaxPagination();
    initDynamicDelete();
    initImageRemoval();
    initDismissible();
    initPermBtn();
    initSpoilers();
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
    document.querySelectorAll('.nav-tabs:not([data-tabs-ready])').forEach(list => {
        list.dataset.tabsReady = '1';
        const updateEdges = () => {
            const first = list.firstElementChild;
            const last = list.lastElementChild;
            if (!first || !last) return;
            const bounds = list.getBoundingClientRect();
            const start = first.getBoundingClientRect();
            const end = last.getBoundingClientRect();
            list.classList.toggle('more-left', Math.min(start.left, end.left) < bounds.left - 1);
            list.classList.toggle('more-right', Math.max(start.right, end.right) > bounds.right + 1);
        };
        const observer = new ResizeObserver(updateEdges);
        observer.observe(list);
        list.addEventListener('scroll', updateEdges, { passive: true });
        list.addEventListener('click', function (e) {
            const tab = e.target.closest('a[href^="#"]');
            const parent = tab?.closest('.nav-tabs-custom');
            if (!parent) return;
            e.preventDefault();
            const target = parent.querySelector(tab.getAttribute('href'));
            if (!target) return;

            // 1. Deactivate current active elements within this container
            parent.querySelector('.nav-tabs li.active')?.classList.remove('active');
            parent.querySelector('.tab-pane.active')?.classList.remove('active');

            // 2. Activate new elements
            tab.parentElement.classList.add('active');
            target.classList.add('active');
        });
    });
}

const initImageRemoval = () => {
    document.querySelectorAll('[data-img="delete"]')?.forEach(function (preview) {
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
    if (!btn) {
        return;
    }
    btn.addEventListener('click', function (e) {
        e.preventDefault();
        window.closeDialog('primary-dialog');
        let permTarget = btn.dataset.target;
        document.querySelector(permTarget).click();
    });
};


window.initForeignSelect();
initRelationForms();
window.initDialogs();

manageTabs();

initAjaxPagination();
initDynamicDelete();
initImageRemoval();
initDismissible();
initAdblocker();
initSpoilers();
