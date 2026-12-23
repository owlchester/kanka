import { createApp } from 'vue'
import VueTippy from 'vue-tippy'
import EntityListing from './EntityListing.vue'

const element = document.getElementById('entities-explorer')

if (element) {
    const { api, mode, module, filters } = element.dataset

    createApp(EntityListing, { api, mode, module, filterConfig: filters ? JSON.parse(filters) : null })
        .use(VueTippy, { theme: 'kanka' })
        .mount(element)
}
