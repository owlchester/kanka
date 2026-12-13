import { createApp } from 'vue';
import NavToggler from "./components/layout/NavToggler.vue";
import NavSearch from "./components/layout/NavSearch.vue";
import NavSwitcher from "./components/layout/NavSwitcher.vue";
import CommandCenter from "./components/search/CommandCenter.vue";
import MobileNavigation from "./components/layout/MobileNavigation.vue";
import vClickOutside from "click-outside-vue3";
import { extractElementProps } from "./utility/extractElementProps.js";

const headerMounts = [
    { selector: 'nav-toggler', component: NavToggler },
    { selector: 'nav-search', component: NavSearch },
    { selector: 'command-center', component: CommandCenter },
    { selector: 'nav-switcher', component: NavSwitcher, plugins: [vClickOutside] },
    { selector: 'mobile-navigation', component: MobileNavigation, plugins: [vClickOutside] },
];

const header = document.querySelector('header');
if (header) {
    headerMounts.forEach(({ selector, component, plugins = [] }) => {
        const el = header.querySelector(selector);
        if (!el) {
            return;
        }
        el.classList.add('contents');
        const app = createApp(component, extractElementProps(el, component));
        plugins.forEach((plugin) => app.use(plugin));
        app.mount(el);
    });
}

const sidebarActionEvents = {
    toggle: 'sidebar:toggle',
    worlds: 'navigation:worlds',
    profile: 'navigation:profile',
    search: 'command-center:open',
};

document.addEventListener('click', (event) => {
    const trigger = event.target?.closest?.('[data-sidebar-action]');
    if (!trigger) {
        return;
    }

    const eventName = sidebarActionEvents[trigger.dataset.sidebarAction];
    if (eventName) {
        window.dispatchEvent(new CustomEvent(eventName));
    }
});

window.addEventListener('navigation:alerts', (event) => {
    const hasAlerts = Boolean(event.detail?.hasAlerts);
    document.querySelectorAll('[data-nav-alert-dot]').forEach((dot) => {
        dot.classList.toggle('hidden', !hasAlerts);
    });
});
