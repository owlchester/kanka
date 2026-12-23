import { createApp } from 'vue';
import Map from './components/relations/Map.vue';

const mapRoot = document.getElementById('relations-map');
if (mapRoot) {
    const app = createApp({});
    app.component('relations-map', Map);
    app.mount(mapRoot);
}

const ACTIVE_CLASSES = ['bg-base-100', 'text-base-content', 'shadow-xs', 'font-medium'];
const INACTIVE_CLASSES = ['text-neutral-content', 'hover:text-base-content'];

function initRelationsSwitcher() {
    const switcher = document.querySelector('[data-relations-switcher]');
    if (!switcher) {
        return;
    }

    const tablePane = document.querySelector('[data-relations-pane="table"]');
    const visualPane = document.querySelector('[data-relations-pane="visual"]');
    const buttons = Array.from(switcher.querySelectorAll('[data-mode]'));
    const pageUrl = switcher.dataset.pageUrl || '';
    let tableLoading = false;

    function updateButtons(activeMode) {
        buttons.forEach((button) => {
            const isActive = button.dataset.mode === activeMode;
            button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            ACTIVE_CLASSES.forEach((cls) => button.classList.toggle(cls, isActive));
            INACTIVE_CLASSES.forEach((cls) => button.classList.toggle(cls, !isActive));
        });
        switcher.dataset.activeMode = activeMode;
    }

    function updateHistory(mode) {
        if (!pageUrl) {
            return;
        }
        const url = new URL(pageUrl, window.location.origin);
        url.searchParams.set('mode', mode);
        if (mode === 'map') {
            const currentOption = new URL(window.location.href).searchParams.get('option');
            if (currentOption) {
                url.searchParams.set('option', currentOption);
            }
        }
        window.history.replaceState({}, '', url.toString());
    }

    async function loadTableOnce() {
        if (!tablePane || tablePane.dataset.tableLoaded === '1' || tableLoading) {
            return;
        }
        const url = tablePane.dataset.tableUrl;
        if (!url) {
            return;
        }
        tableLoading = true;
        tablePane.innerHTML = '<div class="flex items-center justify-center p-12"><i class="fa-solid fa-spinner fa-spin text-2xl" aria-hidden="true"></i></div>';

        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            tablePane.innerHTML = await response.text();
            tablePane.dataset.tableLoaded = '1';
            window.triggerEvent?.();
        } catch (error) {
            console.error(error);
            window.location.href = `${pageUrl}?mode=table`;
        } finally {
            tableLoading = false;
        }
    }

    function switchMode(mode) {
        if (switcher.dataset.activeMode === mode) {
            return;
        }

        updateButtons(mode);
        updateHistory(mode);

        if (mode === 'table') {
            visualPane?.classList.add('hidden');
            tablePane?.classList.remove('hidden');
            loadTableOnce();
            window.dispatchEvent(new CustomEvent('relations:mode', { detail: 'table' }));
            return;
        }

        tablePane?.classList.add('hidden');
        if (visualPane) {
            visualPane.classList.remove('hidden');
            visualPane.querySelectorAll('[data-upsell-copy]').forEach((el) => {
                el.hidden = el.dataset.upsellCopy !== mode;
            });
        }
        window.dispatchEvent(new CustomEvent('relations:mode', { detail: mode }));
    }

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            switchMode(button.dataset.mode);
        });
    });
}

initRelationsSwitcher();
