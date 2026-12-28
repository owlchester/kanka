import { createApp } from 'vue';
import VueTippy from 'vue-tippy';
import vClickOutside from 'click-outside-vue3';
import InventoryApp from './components/InventoryApp.vue';

function mountInventories() {
    const elements = document.querySelectorAll('[data-inventory-app]');
    elements.forEach((element) => {
        if (element.dataset.mounted === '1') {
            return;
        }
        element.dataset.mounted = '1';

        createApp(InventoryApp, {
            api: element.dataset.api,
            entityId: Number(element.dataset.entityId),
            embedded: element.dataset.embedded === '1',
        })
            .use(VueTippy, { theme: 'kanka' })
            .use(vClickOutside)
            .mount(element);
    });
}

mountInventories();
