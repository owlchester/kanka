import { createApp } from 'vue'
import Selection from "./Selection.vue"
import { mountOnce } from '../utility/mountOnce'
import { extractElementProps } from '../utility/extractElementProps'

export const loadGallerySelection = () => {
    document.querySelectorAll('.gallery-selection').forEach(element => {
        const tag = element.querySelector('gallery-selection')
        if (!tag) {
            return
        }
        mountOnce(element, () => createApp(Selection, extractElementProps(tag, Selection)))
    })
}
